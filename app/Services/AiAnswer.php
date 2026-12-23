<?php

namespace App\Services;

final readonly class AiAnswer
{
    /** An empty text means there is nothing to send. */
    public function __construct(public string $text, public bool $needsPerson) {}
}
