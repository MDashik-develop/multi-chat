<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something the owner tells the AI: who it is, what it may promise, prices, rules. */
class AiInstruction extends Model
{
    protected $fillable = ['title', 'body', 'is_active'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
