<?php

namespace App\Services;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/** Translates Meta's webhook payloads into Inbox calls. */
class WebhookProcessor
{
    public function __construct(private Inbox $inbox) {}

    public function handle(array $payload): void
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            match ($payload['object'] ?? null) {
                'page' => $this->messaging(Channel::Messenger, $entry),
                'instagram' => $this->messaging(Channel::Instagram, $entry),
                'whatsapp_business_account' => $this->whatsapp($entry),
                default => null,
            };
        }
    }

    private function messaging(Channel $channel, array $entry): void
    {
        // Meta's docs leave open which shape Unified Login uses for messages, and the
        // dashboard's Test button uses "changes", so both are understood.
        $changes = collect($entry['changes'] ?? [])->pluck('value')->filter(fn ($value) => isset($value['sender']))->all();

        foreach ([...($entry['messaging'] ?? []), ...$changes] as $event) {
            $isEcho = (bool) data_get($event, 'message.is_echo', false);
            $customer = data_get($event, $isEcho ? 'recipient.id' : 'sender.id');

            if (! $customer) {
                continue;
            }

            if (isset($event['message'])) {
                $this->messagingMessage($channel, (string) $customer, $event, $isEcho);
            } elseif (isset($event['postback'])) {
                $this->inbox->record(
                    $this->inbox->conversation($channel, (string) $customer),
                    'in',
                    $event['postback']['mid'] ?? 'postback.'.hash('sha256', json_encode($event)),
                    $this->milliseconds($event['timestamp'] ?? null),
                    ['type' => 'text', 'body' => $event['postback']['title'] ?? $event['postback']['payload'] ?? '[button]'],
                );
            } elseif (isset($event['reaction'])) {
                $reaction = $event['reaction'];
                $this->inbox->react($channel, (string) $customer, (string) ($reaction['mid'] ?? ''),
                    ($reaction['action'] ?? 'react') === 'unreact' ? null : ($reaction['emoji'] ?? '❤️'));
            } elseif (isset($event['delivery']) || isset($event['read'])) {
                $this->messagingReceipt($channel, (string) $customer, $event);
            }
        }
    }

    private function messagingMessage(Channel $channel, string $customer, array $event, bool $isEcho): void
    {
        $message = $event['message'];

        if (empty($message['mid'])) {
            return;
        }

        if ($message['is_deleted'] ?? false) {
            $this->inbox->markDeleted($message['mid']);

            return;
        }

        $conversation = $this->inbox->conversation($channel, $customer);
        $direction = $isEcho ? 'out' : 'in';
        $sentAt = $this->milliseconds($event['timestamp'] ?? null);
        $attachments = array_values($message['attachments'] ?? []);
        $replyTo = data_get($message, 'reply_to.mid') ?? (data_get($message, 'reply_to.story') ? Message::STORY : null);

        if (filled($message['text'] ?? null) || ! $attachments) {
            $this->inbox->record($conversation, $direction, $message['mid'], $sentAt, [
                'type' => filled($message['text'] ?? null) ? 'text' : 'unsupported',
                'body' => $message['text'] ?? null,
                'reply_to' => $replyTo,
            ]);
        }

        foreach ($attachments as $i => $attachment) {
            $url = data_get($attachment, 'payload.url');
            $type = in_array($attachment['type'] ?? '', ['image', 'video', 'audio', 'file', 'sticker'], true) ? $attachment['type'] : null;

            // The first attachment owns the message id unless the text already took it.
            $id = $i === 0 && blank($message['text'] ?? null) ? $message['mid'] : $message['mid'].'#'.$i;

            $this->inbox->record($conversation, $direction, $id, $sentAt, ['reply_to' => $i === 0 ? $replyTo : null, ...($type && $url
                ? ['type' => $type, 'media_ref' => $url]
                // Shared posts, reels and stories: keep the link rather than copy the content.
                : ['type' => $url ? 'text' : 'unsupported', 'body' => $url])]);
        }
    }

    private function messagingReceipt(Channel $channel, string $customer, array $event): void
    {
        $conversation = Conversation::where('channel', $channel)->where('external_id', $customer)->first();

        if (! $conversation) {
            return;
        }

        $status = isset($event['read']) ? 'read' : 'delivered';
        $receipt = $event['read'] ?? $event['delivery'];

        if ($mids = array_filter([...($receipt['mids'] ?? []), $receipt['mid'] ?? null])) {
            $this->inbox->advance($conversation->messages()->whereIn('external_id', $mids), $status);

            // Seeing one message means the earlier ones were seen too.
            if ($status === 'read' && $seen = Message::firstWhere('external_id', $receipt['mid'] ?? '')) {
                $this->inbox->advance($conversation->messages()->where('sent_at', '<=', $seen->sent_at), $status);
            }
        }

        if ($watermark = $receipt['watermark'] ?? null) {
            $this->inbox->advance($conversation->messages()->where('sent_at', '<=', $this->milliseconds($watermark)->format('Y-m-d H:i:s.v')), $status);
        }
    }

    private function whatsapp(array $entry): void
    {
        foreach ($entry['changes'] ?? [] as $change) {
            if (($change['field'] ?? null) !== 'messages') {
                continue;
            }

            $value = $change['value'] ?? [];
            $number = data_get($value, 'metadata.phone_number_id');

            // Replies leave from the saved number, so ignore the account's other numbers.
            if ($number !== Setting::get('whatsapp_phone_number_id')) {
                Log::warning('WhatsApp event ignored: phone number id differs from the one in settings', ['phone_number_id' => $number]);

                continue;
            }

            foreach ($value['messages'] ?? [] as $message) {
                $this->whatsappMessage($message, $value['contacts'] ?? []);
            }

            foreach ($value['statuses'] ?? [] as $status) {
                if (isset(Message::PROGRESS[$status['status']]) || $status['status'] === 'failed') {
                    $this->inbox->advance(
                        Message::where('external_id', $status['id']),
                        $status['status'],
                        data_get($status, 'errors.0.error_data.details') ?? data_get($status, 'errors.0.title'),
                    );
                }
            }
        }
    }

    private function whatsappMessage(array $message, array $contacts): void
    {
        $phone = $message['from'] ?? null;
        $userId = $message['from_user_id'] ?? null;
        $type = $message['type'] ?? 'unsupported';

        if ((! $phone && ! $userId) || $type === 'system') {
            return;
        }

        if ($type === 'reaction') {
            foreach (array_filter([$userId, $phone]) as $customer) {
                $this->inbox->react(Channel::WhatsApp, $customer, (string) data_get($message, 'reaction.message_id'), data_get($message, 'reaction.emoji') ?: null);
            }

            return;
        }

        $contact = collect($contacts)->first(fn ($c) => ($userId && ($c['user_id'] ?? null) === $userId)
            || ($phone && ($c['wa_id'] ?? null) === $phone));

        // Someone first seen by phone only keeps their history once a user id shows up.
        if ($userId && $phone && ! Conversation::where('channel', Channel::WhatsApp)->where('external_id', $userId)->exists()) {
            Conversation::where('channel', Channel::WhatsApp)->where('is_demo', false)->where('external_id', $phone)
                ->update(['external_id' => $userId]);
        }

        // And the other way round: a known phone arriving without its user id.
        $externalId = $userId
            ?? Conversation::where('channel', Channel::WhatsApp)->where('is_demo', false)->where('phone', $phone)->value('external_id')
            ?? $phone;

        $conversation = $this->inbox->conversation(Channel::WhatsApp, $externalId, [
            'phone' => $phone,
            'name' => data_get($contact, 'profile.name'),
            'username' => data_get($contact, 'profile.username'),
        ]);

        $media = $message[$type] ?? [];
        $content = match ($type) {
            'text' => ['type' => 'text', 'body' => $media['body'] ?? ''],
            'image', 'video', 'audio', 'sticker', 'document' => [
                'type' => $type === 'document' ? 'file' : $type,
                'body' => $media['caption'] ?? null,
                'media_ref' => $media['id'] ?? null,
                'media_name' => isset($media['filename']) ? mb_substr($media['filename'], 0, 200) : null,
            ],
            'location' => ['type' => 'text', 'body' => trim('📍 '.($media['name'] ?? '').' https://maps.google.com/?q='.($media['latitude'] ?? '').','.($media['longitude'] ?? ''))],
            'button' => ['type' => 'text', 'body' => $media['text'] ?? '[button]'],
            'interactive' => ['type' => 'text', 'body' => data_get($media, 'button_reply.title') ?? data_get($media, 'list_reply.title') ?? '[button]'],
            default => ['type' => 'unsupported'],
        };

        $this->inbox->record($conversation, 'in', $message['id'], Carbon::createFromTimestamp((int) $message['timestamp']), [...$content, 'reply_to' => data_get($message, 'context.id')]);
    }

    private function milliseconds(int|string|null $timestamp): Carbon
    {
        if (! $timestamp) {
            return now();
        }

        // Test events carry seconds. No real message is from before 1973.
        return (int) $timestamp < 100_000_000_000
            ? Carbon::createFromTimestamp((int) $timestamp)
            : Carbon::createFromTimestampMs((int) $timestamp);
    }
}
