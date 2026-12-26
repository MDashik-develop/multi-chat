<?php

namespace App\Services;

final readonly class AiAnswer
{
    /**
     * @param  string  $text  Empty when there is nothing to send
     * @param  list<string>  $lookups  Which APIs were asked, and for what
     * @param  list<array{url: string, about: string, caption: string}>  $images  Product pictures to send along
     */
    public function __construct(public string $text, public bool $needsPerson, public array $lookups = [], public array $images = []) {}
}
