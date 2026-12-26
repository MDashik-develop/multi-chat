<?php

namespace App\Services;

use Illuminate\Support\Str;

/** Pictures found while looking things up. The AI sees a short name for each, never the link. */
class AiImages
{
    /** @var array<string, string> */
    private array $urls = [];

    /** @var array<string, string> What each picture shows */
    private array $about = [];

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

    public function about(string $name): string
    {
        return $this->about[strtolower($name)] ?? '';
    }

    /** Remembers, for every picture in a result, the product it belongs to. */
    public function learnFrom(mixed $result): void
    {
        $this->learnFromLists($result);
        $this->describe($result); // a result about a single product has no list
    }

    private function learnFromLists(mixed $part): void
    {
        if (! is_array($part)) {
            return;
        }

        // The outermost list holds the products; lists inside one are its variants or extra pictures.
        foreach ($part as $child) {
            array_is_list($part) && is_array($child) ? $this->describe($child) : $this->learnFromLists($child);
        }
    }

    private function describe(mixed $product): void
    {
        if (! is_array($product)) {
            return;
        }

        $names = [];
        array_walk_recursive($product, function (mixed $value) use (&$names): void {
            if (is_string($value) && isset($this->urls[$value])) {
                $names[] = $value;
            }
        });
        $facts = $this->withoutPictures($product);

        if ($facts !== []) {
            $this->about += array_fill_keys($names, Str::limit((string) json_encode($facts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 600));
        }
    }

    private function withoutPictures(array $product): array
    {
        $facts = array_map(fn (mixed $value): mixed => is_array($value) ? $this->withoutPictures($value) : $value, $product);

        return array_filter($facts, fn (mixed $value): bool => $value !== [] && ! (is_string($value) && isset($this->urls[$value])));
    }
}
