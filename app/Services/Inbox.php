<?php

namespace App\Services;

use App\Channels\ChannelException;
use App\Channels\Channels;
use App\Enums\Channel;
use App\Jobs\DownloadMedia;
use App\Jobs\FetchProfile;
use App\Jobs\ReplyWithAi;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Everything that changes a conversation. Knows nothing about HTTP or Blade. */
class Inbox
{
    public function __construct(private Channels $channels, private AiAssistant $assistant) {}

    public function conversation(Channel $channel, string $externalId, array $attributes = []): Conversation
    {
        $attributes = array_filter($attributes, fn ($value) => $value !== null && $value !== '');

        $conversation = Conversation::firstOrCreate(['channel' => $channel, 'external_id' => $externalId], $attributes);

        if (! $conversation->wasRecentlyCreated) {
            $conversation->update($attributes);
        }

        if ($conversation->needsProfile()) {
            FetchProfile::dispatch($conversation)->afterCommit();
        }

        return $conversation;
    }

    /**
     * Stores a message that arrived by webhook. Meta redelivers events, so the
     * same external id must never be counted twice.
     */
    public function record(Conversation $conversation, string $direction, string $externalId, Carbon $sentAt, array $content): Message
    {
        // Left out when empty, so messages keep arriving on a server whose database is not updated yet.
        if (($content['reply_to'] ?? null) === null) {
            unset($content['reply_to']);
        }

        return DB::transaction(function () use ($conversation, $direction, $externalId, $sentAt, $content) {
            $message = Message::firstOrCreate(['external_id' => $externalId], [
                'conversation_id' => $conversation->id,
                'direction' => $direction,
                'status' => $direction === 'in' ? 'received' : 'sent',
                'sent_at' => $sentAt,
                ...$content,
            ]);

            if (! $message->wasRecentlyCreated) {
                return $message;
            }

            $this->touch($conversation, $message);

            if ($message->media_ref) {
                DownloadMedia::dispatch($message)->afterCommit();
            }

            if ($direction === 'in' && $this->assistant->isOnForChannel($conversation->channel)) {
                ReplyWithAi::dispatch($message)->afterCommit();
            }

            return $message;
        });
    }

    private function touch(Conversation $conversation, Message $message): void
    {
        $conversation = Conversation::lockForUpdate()->findOrFail($conversation->id);

        if ($message->direction === 'in') {
            $conversation->unread_count++;
            $conversation->status = 'open';

            if (! $conversation->last_inbound_at || $message->sent_at->gt($conversation->last_inbound_at)) {
                $conversation->last_inbound_at = $message->sent_at;
            }
        }

        // Late deliveries must not replace a newer preview.
        if (! $conversation->last_message_at || $message->sent_at->gte($conversation->last_message_at)) {
            $conversation->last_message_at = $message->sent_at;
            $conversation->preview = $this->previewOf($message);
        }

        $conversation->save();
    }

    private function previewOf(Message $message): string
    {
        return ($message->direction === 'out' ? 'আপনি: ' : '').$message->preview();
    }

    /** @param string|null $emoji Null when the customer took the reaction back */
    public function react(Channel $channel, string $customer, string $externalId, ?string $emoji): void
    {
        $message = Message::with('conversation')->firstWhere('external_id', $externalId);
        $conversation = $message?->conversation;

        // Our own reactions, made in another app, arrive here too.
        if (! $conversation || $conversation->channel !== $channel || ! in_array($customer, [$conversation->external_id, $conversation->phone], true)) {
            return;
        }

        $message->update(['reaction' => $emoji === null ? null : mb_substr($emoji, 0, 8)]);

        $latest = $conversation->messages()->orderByDesc('sent_at')->orderByDesc('id')->first();
        $conversation->update(['preview' => $emoji === null ? $this->previewOf($latest) : Str::limit("{$emoji} দিয়েছে: ".$message->preview(), 120)]);
    }

    /**
     * Puts our reaction on a customer's message, or takes it back.
     *
     * @throws ChannelException
     */
    public function reactTo(Message $message, ?string $emoji): void
    {
        $conversation = $message->conversation;

        if (! $conversation->canReply()) {
            throw new ChannelException('২৪ ঘণ্টা পার হয়ে গেছে, তাই এখন রিঅ্যাকশন দেওয়া যাবে না।');
        }

        // Further attachments of one message are stored as "id#1", "id#2".
        $this->channels->for($conversation)->react($conversation, Str::before((string) $message->external_id, '#'), $emoji);
        $message->update(['our_reaction' => $emoji]);
    }

    /** A courtesy only, so a channel that refuses is left alone for a while and nobody is bothered. */
    public function showTyping(Conversation $conversation): void
    {
        $refused = 'typing-refused:'.$conversation->channel->value;

        if (! $conversation->canReply() || Cache::has($refused)) {
            return;
        }

        try {
            $this->channels->for($conversation)->showTyping($conversation);
        } catch (ChannelException) {
            Cache::put($refused, true, now()->addMinutes(10));
        }
    }

    public function sendText(Conversation $conversation, User $user, string $text): Message
    {
        return $this->send($conversation, $user, ['type' => 'text', 'body' => $text],
            fn ($driver, $message) => $driver->sendText($conversation, $text));
    }

    /** The same path as a typed reply, only without a staff member's name on it. */
    public function sendAiText(Conversation $conversation, string $text): Message
    {
        return $this->send($conversation, null, ['type' => 'text', 'body' => $text, 'is_ai' => true],
            fn ($driver, $message) => $driver->sendText($conversation, $text));
    }

    /**
     * @param  string  $about  The product it shows, for the AI to remember
     * @param  string  $caption  For the customer, on WhatsApp only: elsewhere it would be a message of its own
     */
    public function sendAiImage(Conversation $conversation, string $jpeg, string $about = '', string $caption = ''): Message
    {
        $path = 'media/'.$conversation->id.'/'.Str::uuid().'.jpg';
        Storage::put($path, $jpeg);

        $body = $conversation->channel === Channel::WhatsApp && $caption !== '' ? $caption : null;

        return $this->send($conversation, null, ['type' => 'image', 'body' => $body, 'media_mime' => 'image/jpeg', 'media_path' => $path, 'is_ai' => true, ...($about === '' ? [] : ['about' => $about])],
            fn ($driver, $message) => $driver->sendImage($conversation, $message));
    }

    public function sendImage(Conversation $conversation, User $user, UploadedFile $image): Message
    {
        $content = [
            'type' => 'image',
            'media_mime' => $image->getMimeType(),
            'media_path' => $image->store('media/'.$conversation->id),
        ];

        return $this->send($conversation, $user, $content,
            fn ($driver, $message) => $driver->sendImage($conversation, $message));
    }

    public function sendAudio(Conversation $conversation, User $user, UploadedFile $audio): Message
    {
        $format = $conversation->channel->audioFormat();
        $content = [
            'type' => 'audio',
            'media_mime' => $format === 'wav' ? 'audio/wav' : 'audio/mpeg',
            'media_path' => $audio->storeAs('media/'.$conversation->id, Str::uuid().'.'.$format),
        ];

        return $this->send($conversation, $user, $content,
            fn ($driver, $message) => $driver->sendAudio($conversation, $message));
    }

    private function send(Conversation $conversation, ?User $user, array $content, callable $deliver): Message
    {
        if (! $conversation->canReply()) {
            throw new ChannelException('২৪ ঘণ্টা পার হয়ে গেছে। কাস্টমার আবার মেসেজ দিলে রিপ্লাই করা যাবে।');
        }

        $message = DB::transaction(function () use ($conversation, $user, $content) {
            $message = $conversation->messages()->create([
                ...$content,
                'direction' => 'out',
                'user_id' => $user?->id,
                'status' => 'pending',
                'sent_at' => now(),
            ]);
            $this->touch($conversation, $message);

            return $message;
        });

        // Once a person answers, the AI stays out of this chat until it is switched back on.
        if ($user && $this->assistant->isOnForChannel($conversation->channel)) {
            $conversation->update(['ai_status' => 'paused']);
        }

        try {
            $this->confirmSent($message, $deliver($this->channels->for($conversation), $message));
        } catch (ChannelException $e) {
            $message->update(['status' => 'failed', 'error' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);
            $message->update(['status' => 'failed', 'error' => 'সার্ভারে সমস্যা হয়েছে। আবার পাঠানোর আগে দেখে নিন মেসেজটা গেছে কি না।']);
        }

        return $message;
    }

    /** Meta may echo our own message back before its API call returns; keep our copy. */
    private function confirmSent(Message $message, string $externalId): void
    {
        $confirm = fn () => DB::transaction(function () use ($message, $externalId) {
            Message::where('external_id', $externalId)->whereKeyNot($message->id)->delete();
            $message->update(['status' => 'sent', 'external_id' => $externalId]);
        });

        try {
            $confirm();
        } catch (UniqueConstraintViolationException) {
            $confirm();
        }
    }

    /** Moves outgoing messages forward to a status, never backwards. */
    public function advance($messages, string $status, ?string $error = null): void
    {
        $earlier = $status === 'failed'
            ? ['pending', 'sent']
            : array_keys(array_filter(Message::PROGRESS, fn ($rank) => $rank < Message::PROGRESS[$status]));

        $messages->where('direction', 'out')->whereNotNull('external_id')->whereIn('status', $earlier)
            ->update(['status' => $status, 'error' => $error]);
    }

    public function markDeleted(string $externalId): void
    {
        $message = Message::firstWhere('external_id', $externalId);

        if (! $message) {
            return;
        }

        if ($message->media_path) {
            Storage::delete($message->media_path);
        }

        $message->update(['type' => 'deleted', 'body' => null, 'transcript' => null, 'about' => null, 'media_ref' => null, 'media_path' => null, 'media_mime' => null, 'media_name' => null]);

        $latest = $message->conversation->messages()->orderByDesc('sent_at')->orderByDesc('id')->first();
        if ($latest->is($message)) {
            $message->conversation->update(['preview' => $message->preview()]);
        }
    }

    /** Permanently removes a customer's chat and files, as promised on the data deletion page. */
    public function delete(Conversation $conversation): void
    {
        $directory = 'media/'.$conversation->id;
        $conversation->delete(); // messages go with it
        Storage::deleteDirectory($directory);
    }

    public function markRead(Conversation $conversation): void
    {
        if ($conversation->unread_count > 0) {
            $conversation->update(['unread_count' => 0]);
        }
    }
}
