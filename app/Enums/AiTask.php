<?php

namespace App\Enums;

/** What an AI call was for. */
enum AiTask: string
{
    case Reply = 'reply';
    case Voice = 'voice';
    case TryOut = 'try';

    public function label(): string
    {
        return match ($this) {
            self::Reply => 'কাস্টমারকে উত্তর',
            self::Voice => 'ভয়েস শোনা',
            self::TryOut => 'আপনার পরীক্ষা',
        };
    }
}
