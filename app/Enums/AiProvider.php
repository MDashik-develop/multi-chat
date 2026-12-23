<?php

namespace App\Enums;

/** Both speak the same chat completions format, so one client serves either. */
enum AiProvider: string
{
    case Gemini = 'gemini';
    case Gpt = 'gpt';

    public function label(): string
    {
        return match ($this) {
            self::Gemini => 'Gemini',
            self::Gpt => 'GPT',
        };
    }

    public function defaultUrl(): string
    {
        return match ($this) {
            self::Gemini => 'https://generativelanguage.googleapis.com/v1beta/openai',
            self::Gpt => 'https://api.openai.com/v1',
        };
    }

    public function defaultModel(): string
    {
        return match ($this) {
            self::Gemini => 'gemini-3.8-flash',
            self::Gpt => 'gpt-6-luna',
        };
    }

    public function keyPage(): string
    {
        return match ($this) {
            self::Gemini => 'https://aistudio.google.com/apikey',
            self::Gpt => 'https://platform.openai.com/api-keys',
        };
    }

    public function modelPage(): string
    {
        return match ($this) {
            self::Gemini => 'https://ai.google.dev/gemini-api/docs/models',
            self::Gpt => 'https://platform.openai.com/docs/models',
        };
    }
}
