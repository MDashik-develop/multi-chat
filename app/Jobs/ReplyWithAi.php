<?php

namespace App\Jobs;

use App\Channels\ChannelException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Services\AiAnswer;
use App\Services\AiAssistant;
use App\Services\AiClient;
use App\Services\AiException;
use App\Services\Inbox;
use App\Services\ProductPhoto;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ReplyWithAi implements ShouldQueue
{
    use Queueable;

    /** Stops an endless exchange with another bot, and the bill that comes with it. */
    public const MAX_PER_HOUR = 20;

    private const MAX_VOICES = 2;

    /** The host may kill the process halfway. Trying again is safe: a chat that has an answer is skipped. */
    public int $tries = 2;

    /** Up to four AI calls with lookups in between. Must stay below the queue's retry_after. */
    public int $timeout = 220;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Message $message) {}

    public function handle(AiAssistant $assistant, Inbox $inbox, ProductPhoto $photos): void
    {
        $conversation = $this->message->conversation;
        // Stays visible if the process dies before the outcome is noted.
        $this->note($conversation, 'শুরু হয়েছিল, কিন্তু শেষ হয়নি');

        $this->note($conversation, $this->answer($assistant, $inbox, $photos, $conversation));
    }

    /** @return string What happened, for the admin */
    private function answer(AiAssistant $assistant, Inbox $inbox, ProductPhoto $photos, Conversation $conversation): string
    {
        if ($reason = $this->reasonToSkip($assistant, $conversation)) {
            return $reason;
        }

        if ($conversation->messages()->where('is_ai', true)->where('type', 'text')->where('sent_at', '>', now()->subHour())->count() >= self::MAX_PER_HOUR) {
            $conversation->update(['ai_status' => 'handoff']);

            return 'এক ঘণ্টায় '.self::MAX_PER_HOUR.'টা উত্তর হয়ে গেছে, তাই স্টাফকে দিয়েছে';
        }

        $inbox->showTyping($conversation);
        $this->listen($assistant, $conversation);

        try {
            $answer = $assistant->answer($conversation);
        } catch (AiException $e) {
            $assistant->rememberError($e);

            return 'উত্তর লিখতে পারেনি: '.$e->getMessage();
        }

        $pictures = [];

        foreach ($answer->images as $image) {
            if ($jpeg = $photos->fetch($image['url'])) {
                $pictures[] = ['jpeg' => $jpeg, 'about' => $image['about'], 'caption' => $image['caption']];
            }
        }

        // Writing took seconds. Look again before sending, one job at a time per chat.
        return Cache::lock('ai-reply:'.$conversation->id, 120)->block(20, fn (): string => $this->reasonToSkip($assistant, $conversation->refresh())
            ?? $this->deliver($inbox, $conversation, $answer, $pictures));
    }

    /** Puts new voice messages into words. One that fails stays a voice message, which the AI leaves to a person. */
    private function listen(AiAssistant $assistant, Conversation $conversation): void
    {
        $lastReply = $conversation->messages()->where('direction', 'out')->max('sent_at');

        $voices = $conversation->messages()->where('direction', 'in')->where('type', 'audio')->whereNull('transcript')
            ->when($lastReply, fn ($query) => $query->where('sent_at', '>', $lastReply))
            ->orderByDesc('sent_at')->limit(self::MAX_VOICES)->get();

        foreach ($voices as $voice) {
            try {
                if (! $voice->media_path) {
                    app()->call([new DownloadMedia($voice), 'handle']);
                }

                $audio = $voice->media_path ? Storage::get($voice->media_path) : null;

                if ($audio !== null) {
                    $voice->update(['transcript' => app(AiClient::class)->transcribe($audio, $voice->media_mime, $conversation->id)]);
                }
            } catch (AiException $e) {
                $assistant->rememberError($e);
            } catch (ChannelException|HttpClientException) {
                // DownloadMedia has its own job, which keeps trying.
            }
        }
    }

    /** Null while an answer is wanted. */
    private function reasonToSkip(AiAssistant $assistant, Conversation $conversation): ?string
    {
        return match (true) {
            ! $assistant->isOnForChannel($conversation->channel) => 'বাদ দিয়েছে: এই চ্যানেলে AI বন্ধ',
            $conversation->ai_status === 'paused' => 'বাদ দিয়েছে: স্টাফ নিজে রিপ্লাই দেওয়ায় এই চ্যাটে AI থেমে আছে। চ্যাটের উপরের রোবট আইকনে চেপে চালু করুন',
            $conversation->ai_status === 'handoff' => 'বাদ দিয়েছে: চ্যাটটা মানুষের জন্য অপেক্ষা করছে। চ্যাটের উপরের রোবট আইকনে চেপে AI চালু করুন',
            ! $conversation->canReply(), $this->message->sent_at->lte(now()->subHour()) => 'বাদ দিয়েছে: মেসেজটা পুরোনো',
            // That message has its own job, or someone already replied.
            $conversation->messages()->orderByDesc('sent_at')->orderByDesc('id')->value('id') !== $this->message->id => 'বাদ দিয়েছে: এর পরে আরও মেসেজ আছে',
            default => null,
        };
    }

    private function note(Conversation $conversation, string $outcome): void
    {
        Setting::put('ai_last_run', now(config('app.display_timezone'))->format('d/m/Y g:i:s A').', '.$conversation->displayName().' ('.$conversation->channel->label().'): '.$outcome);
    }

    /** @param list<array{jpeg: string, about: string, caption: string}> $pictures */
    private function deliver(Inbox $inbox, Conversation $conversation, AiAnswer $answer, array $pictures): string
    {
        // A promised picture that is missing needs a person as much as a missing answer.
        $needsPerson = $answer->needsPerson || $conversation->channel->textProblem($answer->text) !== null || count($pictures) < count($answer->images);

        // Pictures first, so the chat ends with the text and its question.
        foreach ($pictures as $picture) {
            try {
                $needsPerson = $inbox->sendAiImage($conversation, $picture['jpeg'], $picture['about'], $picture['caption'])->status === 'failed' || $needsPerson;
            } catch (ChannelException) {
                $needsPerson = true;
            }
        }

        if ($answer->text !== '' && $conversation->channel->textProblem($answer->text) === null) {
            try {
                $needsPerson = $inbox->sendAiText($conversation, $answer->text)->status === 'failed' || $needsPerson;
            } catch (ChannelException) {
                $needsPerson = true;
            }
        }

        // Unread then means: a person should look at this.
        if ($needsPerson) {
            $conversation->update(['ai_status' => 'handoff']);

            return 'নিশ্চিত ছিল না, তাই স্টাফকে দিয়েছে';
        }

        $inbox->markRead($conversation->refresh());

        return $answer->text === '' && $pictures === [] ? 'উত্তর দেওয়ার দরকার মনে করেনি' : 'উত্তর দিয়েছে';
    }
}
