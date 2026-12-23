<?php

namespace App\Models;

use App\Enums\Channel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Conversation extends Model
{
    /** Meta accepts free-form replies for this long after the customer's last message. */
    public const WINDOW_HOURS = 24;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'is_demo' => 'boolean',
            'last_inbound_at' => 'datetime',
            'last_message_at' => 'datetime',
            'ordered_at' => 'datetime',
            'profile_checked_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** Names and pictures change, so they are looked up again after a week. WhatsApp offers no lookup. */
    public function needsProfile(): bool
    {
        return ! $this->is_demo && $this->channel !== Channel::WhatsApp
            && ($this->profile_checked_at === null || $this->profile_checked_at->lt(now()->subWeek()));
    }

    public function displayName(): string
    {
        return $this->name ?: $this->username ?: ($this->phone ? '+'.$this->phone : $this->channel->label().' কাস্টমার');
    }

    public function windowClosesAt(): ?Carbon
    {
        return $this->last_inbound_at?->copy()->addHours(self::WINDOW_HOURS);
    }

    public function canReply(): bool
    {
        return $this->windowClosesAt()?->isFuture() ?? false;
    }
}
