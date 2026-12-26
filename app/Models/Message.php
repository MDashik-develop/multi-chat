<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    /** Order in which an outgoing message progresses. "failed" is handled separately. */
    public const PROGRESS = ['pending' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    /** What staff can react with. */
    public const REACTIONS = ['❤️', '👍', '😆', '😮', '😢', '🙏'];

    /** Stands in reply_to for an Instagram story, which is not a message. */
    public const STORY = 'story';

    protected $guarded = ['id'];

    // Keep milliseconds: they put quick successive messages in the right order.
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'is_ai' => 'boolean'];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preview(): string
    {
        if (filled($this->body)) {
            return str($this->body)->squish()->limit(120)->toString();
        }

        return match ($this->type) {
            'image' => '📷 ছবি',
            'video' => '🎬 ভিডিও',
            'audio' => '🎤 অডিও',
            'sticker' => 'স্টিকার',
            'file' => '📎 ফাইল',
            'deleted' => 'মেসেজটি মুছে ফেলা হয়েছে',
            default => 'এই ধরনের মেসেজ এখানে দেখানো যায় না',
        };
    }
}
