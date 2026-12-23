<?php

namespace App\Services;

final readonly class AiAnswer
{
    /**
     * @param  string  $text  Empty when there is nothing to send
     * @param  list<string>  $lookups  Which APIs were asked, and for what
     */
    public function __construct(public string $text, public bool $needsPerson, public array $lookups = []) {}
}
