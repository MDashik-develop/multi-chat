<?php

namespace App\Enums;

enum ParameterType: string
{
    case Text = 'text';
    case Number = 'number';
    case YesNo = 'boolean';
    case Choice = 'choice';
    case Json = 'json';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'লেখা',
            self::Number => 'সংখ্যা',
            self::YesNo => 'হ্যাঁ বা না (1 বা 0 যায়)',
            self::Choice => 'তালিকা থেকে একটা',
            self::Json => 'তালিকা বা একসাথে অনেক তথ্য (JSON)',
            self::Fixed => 'সবসময় একই মান',
        };
    }
}
