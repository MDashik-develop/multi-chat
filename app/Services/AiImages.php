<?php

namespace App\Services;

/** Pictures found while looking things up. The AI sees a short name for each, never the link. */
class AiImages
{
    /** @var array<string, string> */
    private array $urls = [];

    public static function isImageUrl(mixed $value): bool
    {
        return is_string($value) && preg_match('~^https://\S+\.(jpe?g|png|webp)(\?\S*)?$~i', $value) === 1;
    }

    public function name(string $url): string
    {
        $name = array_search($url, $this->urls, true) ?: 'img_'.(count($this->urls) + 1);
        $this->urls[$name] = $url;

        return $name;
    }

    public function url(string $name): ?string
    {
        return $this->urls[strtolower($name)] ?? null;
    }
}
