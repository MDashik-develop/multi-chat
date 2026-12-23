<?php

namespace App\Jobs;

use App\Channels\ChannelException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use App\Services\AiAnswer;
use App\Services\AiAssistant;
use App\Services\AiException;
use App\Services\Inbox;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class ReplyWithAi implements ShouldQueue
{
    use Queueable;

    /** Stops an endless exchange with another bot, and the bill that comes with it. */
    public const MAX_PER_HOUR = 20;

    /** A retry could answer the customer twice. */
    public int $tries = 1;

    public int $timeout = 90;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Message $message) {}

    public function handle(AiAssistant $assistant, Inbox $inbox): void
    {
        $conversation = $this->message->conversation;

        if (! $this->isStillWanted($assistant, $conversation)) {
            return;
        }

        if ($conversation->messages()->where('is_ai', true)->where('sent_at', '>', now()->subHour())->count() >= self::MAX_PER_HOUR) {
            $conversation->update(['ai_status' => 'handoff']);

            return;
        }

        try {
            $answer = $assistant->answer($conversation);
        } catch (AiException $e) {
            Setting::put('ai_last_error', now(config('app.display_timezone'))->format('d/m/Y g:i A').': '.$e->getMessage());

            return;
        }

        // Writing took seconds. Look again before sending, one job at a time per chat.
        Cache::lock('ai-reply:'.$conversation->id, 60)->block(20, function () use ($assistant, $inbox, $conversation, $answer): void {
            if ($this->isStillWanted($assistant, $conversation->refresh())) {
                $this->deliver($inbox, $conversation, $answer);
            }
        });
    }

    /** False once the customer wrote more (that message has its own job) or anyone replied. */
    private function isStillWanted(AiAssistant $assistant, Conversation $conversation): bool
    {
        return $assistant->mayAnswer($conversation)
            && $this->message->sent_at->gt(now()->subHour())
            && $conversation->messages()->orderByDesc('sent_at')->orderByDesc('id')->value('id') === $this->message->id;
    }

    private function deliver(Inbox $inbox, Conversation $conversation, AiAnswer $answer): void
    {
        $needsPerson = $answer->needsPerson || $conversation->channel->textProblem($answer->text) !== null;

        if ($answer->text !== '' && $conversation->channel->textProblem($answer->text) === null) {
            try {
                $needsPerson = $inbox->sendAiText($conversation, $answer->text)->status === 'failed' || $needsPerson;
            } catch (ChannelException) {
                $needsPerson = true;
            }
        }

        // Unread then means: a person should look at this.
        $needsPerson ? $conversation->update(['ai_status' => 'handoff']) : $inbox->markRead($conversation->refresh());
    }
}
