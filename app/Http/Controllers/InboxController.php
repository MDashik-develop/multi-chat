<?php

namespace App\Http\Controllers;

use App\Channels\ChannelException;
use App\Enums\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Services\AiAssistant;
use App\Services\Inbox;
use App\Services\QueueAfterResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class InboxController extends Controller
{
    private const PAGE = 50;

    public function __construct(private Inbox $inbox) {}

    public function index(Request $request)
    {
        return view('inbox', $this->data($request));
    }

    public function show(Request $request, Conversation $conversation)
    {
        $this->inbox->markRead($conversation);

        return view('inbox', $this->data($request, $conversation));
    }

    /** The parts of the page that change on their own, as HTML. */
    public function poll(Request $request, QueueAfterResponse $queue)
    {
        $queue->nudge();

        $conversation = $request->integer('chat') ? Conversation::find($request->integer('chat')) : null;

        if ($conversation && $request->boolean('visible')) {
            $this->inbox->markRead($conversation);
        }

        $data = $this->data($request, $conversation);

        return response()->json([
            'unread' => $data['unread'],
            'unreadBy' => $data['unreadBy'],
            'list' => view('partials.list', $data)->render(),
            'thread' => $conversation ? view('partials.thread', $data)->render() : null,
            'window' => $conversation ? view('partials.window', $data)->render() : null,
            'canReply' => $conversation?->canReply() ?? false,
        ]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'body' => ['nullable', 'required_without_all:image,audio', 'string', function ($attribute, $value, $fail) use ($conversation) {
                if ($problem = $conversation->channel->textProblem($value)) {
                    $fail($problem);
                }
            }],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=4096,max_height=4096'],
            'audio' => ['nullable', 'file', 'mimetypes:'.($conversation->channel->audioFormat() === 'wav' ? 'audio/wav,audio/x-wav' : 'audio/mpeg'), 'max:16384'],
        ], [
            'body.required_without_all' => 'কিছু লিখুন, অথবা ছবি বা ভয়েস দিন।',
            'audio.*' => 'ভয়েসটা নেওয়া যায়নি। ছোট করে আবার রেকর্ড করুন।',
            'image.*' => 'ছবি JPG বা PNG হতে হবে, সর্বোচ্চ ৫ MB ও ৪০৯৬ পিক্সেল।',
        ]);

        try {
            if ($request->hasFile('image')) {
                $this->inbox->sendImage($conversation, $request->user(), $request->file('image'));
            }
            if ($request->hasFile('audio')) {
                $this->inbox->sendAudio($conversation, $request->user(), $request->file('audio'));
            }
            if (filled($data['body'] ?? null)) {
                $this->inbox->sendText($conversation, $request->user(), $data['body']);
            }
        } catch (ChannelException $e) {
            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage()], 422)
                : back()->withInput()->withErrors(['body' => $e->getMessage()]);
        }

        return $request->expectsJson() ? response()->json(['ok' => true]) : redirect()->route('chat', $conversation);
    }

    public function react(Request $request, Conversation $conversation, Message $message): JsonResponse
    {
        abort_unless($message->direction === 'in' && $message->external_id, 404);
        $data = $request->validate(['emoji' => ['nullable', Rule::in(Message::REACTIONS)]]);

        try {
            $this->inbox->reactTo($message, $data['emoji'] ?? null);
        } catch (ChannelException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    public function typing(Conversation $conversation): Response
    {
        $this->inbox->showTyping($conversation);

        return response()->noContent();
    }

    public function update(Request $request, Conversation $conversation)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['open', 'closed'])],
            'assigned_to' => ['sometimes', 'nullable', Rule::exists('users', 'id')->where('is_active', true)],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'ordered' => ['sometimes', 'boolean'],
            'ai' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['ordered'])) {
            $data['ordered_at'] = $data['ordered'] ? now() : null;
        }
        if (isset($data['ai'])) {
            $data['ai_status'] = $data['ai'] ? null : 'paused';
        } elseif (($data['status'] ?? null) === 'closed') {
            $data['ai_status'] = null; // the next conversation starts fresh
        }
        $conversation->update(Arr::except($data, ['ordered', 'ai']));

        // The confirmation shows in the details panel, so only its own fields ask for it.
        return isset($data['ordered']) || isset($data['status']) || isset($data['ai']) ? back() : back()->with('ok', 'সেভ হয়েছে।');
    }

    public function destroy(Conversation $conversation)
    {
        $this->inbox->delete($conversation);

        return redirect()->route('inbox');
    }

    private function data(Request $request, ?Conversation $conversation = null): array
    {
        $filters = [
            'channel' => Channel::tryFrom((string) $request->query('channel'))?->value,
            'view' => in_array($request->query('view'), ['mine', 'closed'], true) ? $request->query('view') : 'open',
            'q' => trim((string) $request->string('q')),
        ];
        $limit = min(max($request->integer('limit', self::PAGE), self::PAGE), 1000);
        $listLimit = min(max($request->integer('more', self::PAGE), self::PAGE), 1000);

        $conversations = Conversation::with('assignee')
            ->when($filters['channel'], fn ($query, $channel) => $query->where('channel', $channel))
            ->when($filters['q'] === '', fn ($query) => $query->where('status', $filters['view'] === 'closed' ? 'closed' : 'open'))
            ->when($filters['view'] === 'mine', fn ($query) => $query->where('assigned_to', $request->user()->id))
            ->when($filters['q'] !== '', function ($query) use ($filters) {
                $like = '%'.addcslashes($filters['q'], '%_\\').'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('username', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('messages', fn ($m) => $m->where('body', 'like', $like)));
            })
            ->orderByDesc('last_message_at')->orderByDesc('id')->limit($listLimit + 1)->get();

        $messages = $conversation
            ? $conversation->messages()->with('user')->orderByDesc('sent_at')->orderByDesc('id')->limit($limit + 1)->get()
            : collect();

        // Open chats with something unread, per channel. Channels without any are left out.
        $unreadBy = Conversation::where('status', 'open')->where('unread_count', '>', 0)
            ->groupBy('channel')->selectRaw('channel, count(*) as total')->toBase()->pluck('total', 'channel')->map(fn ($n) => (int) $n);

        return [
            'filters' => array_filter($filters),
            'query' => $filters,
            'conversations' => $conversations->take($listLimit),
            'moreConversations' => $conversations->count() > $listLimit ? $listLimit + self::PAGE : null,
            'conversation' => $conversation?->load('assignee'),
            'messages' => $messages->take($limit)->reverse()->values(),
            // The messages being answered, which may be older than the ones on the page.
            'quoted' => $messages->pluck('reply_to')->filter()->isEmpty() ? collect() : $conversation->messages()->with('user')
                ->whereIn('external_id', $messages->pluck('reply_to')->filter()->unique())->get()->keyBy('external_id'),
            'olderLimit' => $messages->count() > $limit ? $limit + self::PAGE : null,
            'aiIsOn' => $conversation !== null && app(AiAssistant::class)->isOnForChannel($conversation->channel),
            'staff' => $conversation ? User::where('is_active', true)->orWhere('id', $conversation->assigned_to)->orderBy('name')->get() : collect(),
            'unread' => $unreadBy->sum(),
            'unreadBy' => (object) $unreadBy->all(),
        ];
    }
}
