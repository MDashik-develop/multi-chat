<?php

namespace App\Models;

use App\Enums\AiTask;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The size of one AI call. The words themselves stay in the chat. */
class AiUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['conversation_id', 'task', 'provider', 'model', 'input_tokens', 'output_tokens'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['task' => AiTask::class, 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
