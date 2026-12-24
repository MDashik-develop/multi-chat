<?php

namespace App\Services;

use App\Enums\ParameterType;
use App\Models\AiApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Describes the owner's APIs to the AI, and calls them on its behalf. */
class AiApiClient
{
    private const MAX_ITEMS = 10;

    private const MAX_TEXT = 400;

    private const MAX_RESULT = 8000;

    /** @return array<string, mixed> The API as a function in the chat completions format. */
    public function describe(AiApi $api): array
    {
        $properties = [];
        $required = [];

        foreach ($api->askable() as $key => $parameter) {
            $properties[$key] = array_filter([
                'type' => match (ParameterType::from($parameter['type'])) {
                    ParameterType::Number => 'number',
                    ParameterType::YesNo => 'boolean',
                    default => 'string',
                },
                'description' => (string) $parameter['meaning'],
                'enum' => $parameter['type'] === ParameterType::Choice->value ? AiApi::choices($parameter) : null,
            ]);

            if ($parameter['required']) {
                $required[] = $key;
            }
        }

        return ['type' => 'function', 'function' => [
            'name' => $this->functionName($api),
            'description' => "{$api->name}: {$api->purpose}".$this->legend($api),
            'parameters' => array_filter(['type' => 'object', 'properties' => (object) $properties, 'required' => $required]),
        ]];
    }

    private function legend(AiApi $api): string
    {
        $lines = array_map(fn (array $field): string => "- {$field['path']}: {$field['meaning']}".($field['kind'] === 'image' ? ' (a picture)' : ''), $api->fields ?? []);

        return $lines === [] ? '' : "\nWhat the fields of the result mean (* stands for each item):\n".implode("\n", $lines);
    }

    public function functionName(AiApi $api): string
    {
        return 'api_'.$api->id;
    }

    /**
     * @param  array<string, mixed>  $arguments  Keyed as in AiApi::askable()
     *
     * @throws AiException
     */
    public function call(AiApi $api, array $arguments, AiImages $images): string
    {
        return $this->present($api, $this->fetch($api, $arguments), $images);
    }

    /**
     * @param  array<string, mixed>  $arguments
     *
     * @throws AiException
     */
    public function fetch(AiApi $api, array $arguments): mixed
    {
        [$url, $query] = $this->address($api, $arguments);

        try {
            $request = Http::acceptJson()->connectTimeout(4)->timeout(10)->withoutRedirecting();

            if ($api->header_name && $api->header_value) {
                $request = $request->withHeaders([$api->header_name => $api->header_value]);
            }

            $response = $request->get($url, $query);
        } catch (ConnectionException) {
            throw new AiException("“{$api->name}” API-র সাথে যোগাযোগ করা যায়নি।");
        }

        if (! $response->successful()) {
            throw new AiException("“{$api->name}” API কাজ করেনি (HTTP {$response->status()}). ".match (true) {
                $response->redirect() => 'ঠিকানাটা অন্য জায়গায় পাঠাচ্ছে, শেষ ঠিকানাটাই URL হিসেবে দিন।',
                in_array($response->status(), [401, 403], true) => 'Header-এর key ঠিক আছে কি না দেখুন।',
                $response->status() === 404 => 'URL ঠিক আছে কি না দেখুন।',
                default => '',
            });
        }

        $data = json_decode($response->body(), true);

        if ($data === null) {
            throw new AiException("“{$api->name}” API থেকে JSON আসেনি। এটা হয়তো ওয়েবপেজের লিংক, API-র নয়।");
        }

        return $data;
    }

    /** What the AI gets to see: only the described fields, or everything but the shop's costs. */
    public function present(AiApi $api, mixed $data, AiImages $images): string
    {
        $paths = array_column($api->fields ?? [], 'path');

        if ($paths !== []) {
            $data = $this->pick($data, $paths);
        }

        $short = $this->shorten($data, $images, hideCosts: $paths === []);

        if ($short === [] || $short === null) {
            return '{"result":"Nothing found"}';
        }

        return Str::limit((string) json_encode($short, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), self::MAX_RESULT, ' [cut]');
    }

    /**
     * Every kind of value in a result, so the owner can pick from a list instead of typing paths.
     *
     * @return list<array{path: string, sample: string, kind: string, isCost: bool}>
     */
    public function fieldsIn(mixed $data): array
    {
        $found = [];
        $walk = function (mixed $value, string $path) use (&$walk, &$found): void {
            if (is_array($value)) {
                foreach (array_is_list($value) ? array_slice($value, 0, 3) : $value as $key => $child) {
                    $walk($child, $this->step($path, $value, $key));
                }
            } elseif ($path !== '' && $value !== null && $value !== '' && ! isset($found[$path])) {
                $found[$path] = [
                    'path' => $path,
                    'sample' => Str::limit(is_bool($value) ? ($value ? 'true' : 'false') : Str::squish(strip_tags((string) $value)), 80),
                    'kind' => AiImages::isImageUrl($value) ? 'image' : 'data',
                    'isCost' => $this->isCost((string) Str::afterLast($path, '.')),
                ];
            }
        };
        $walk($data, '');

        return array_slice(array_values($found), 0, 100);
    }

    /** "data" and item 3 of a list become "data.*". */
    private function step(string $path, array $parent, int|string $key): string
    {
        return ltrim($path.'.'.(array_is_list($parent) ? '*' : $key), '.');
    }

    /** @param list<string> $paths */
    private function pick(mixed $data, array $paths, string $path = ''): mixed
    {
        if (in_array($path, $paths, true)) {
            return $data;
        }

        if (! is_array($data)) {
            return null;
        }

        $picked = [];

        foreach ($data as $key => $value) {
            $part = $this->pick($value, $paths, $this->step($path, $data, $key));

            if ($part !== null && $part !== []) {
                $picked[$key] = $part;
            }
        }

        return array_is_list($data) ? array_values($picked) : $picked;
    }

    /** What the shop paid is nobody else's business. Delivery and similar charges are not meant. */
    private function isCost(string $key): bool
    {
        return preg_match('/^(buy|buying|cost|purchase|wholesale)(_price|_amount|_rate)?$|profit|margin/', Str::snake($key)) === 1;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array{string, array<string, string>}
     */
    private function address(AiApi $api, array $arguments): array
    {
        $values = [];

        foreach ($api->parameters as $parameter) {
            if ($parameter['type'] === ParameterType::Fixed->value) {
                $values[$parameter['name']] = (string) $parameter['value'];
            }
        }

        foreach ($api->askable() as $key => $parameter) {
            $value = $this->clean($parameter, $arguments[$key] ?? null);

            if ($value !== null) {
                $values[$parameter['name']] = $value;
            } elseif ($parameter['required']) {
                throw new AiException("“{$parameter['name']}” ছাড়া “{$api->name}” খোঁজা যায় না।");
            }
        }

        $url = $api->url;

        // A name written as {name} in the address goes there instead of in the query.
        foreach ($values as $name => $value) {
            if (str_contains($url, '{'.$name.'}')) {
                if (in_array($value, ['.', '..'], true)) {
                    throw new AiException("“{$name}”-এর মান ঠিক নেই।");
                }
                $url = str_replace('{'.$name.'}', rawurlencode($value), $url);
                unset($values[$name]);
            }
        }

        return [$url, $values];
    }

    /** What the AI sends is checked like any other input. */
    private function clean(array $parameter, mixed $value): ?string
    {
        if ($value === null || $value === '' || is_array($value)) {
            return null;
        }

        $clean = match (ParameterType::from($parameter['type'])) {
            ParameterType::Number => is_numeric($value) ? (string) ($value + 0) : null,
            ParameterType::YesNo => match (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) {
                true => '1', false => '0', null => null,
            },
            ParameterType::Choice => in_array((string) $value, AiApi::choices($parameter), true) ? (string) $value : null,
            default => Str::limit(trim((string) $value), 200, ''),
        };

        return $clean ?? throw new AiException("“{$parameter['name']}”-এর মান ঠিক নেই।");
    }

    /** Shops return far more than an answer needs, and every word costs money. */
    private function shorten(mixed $data, AiImages $images, bool $hideCosts): mixed
    {
        if (AiImages::isImageUrl($data)) {
            return $images->name($data);
        }

        if (is_string($data)) {
            return Str::limit(Str::squish(strip_tags($data)), self::MAX_TEXT);
        }

        if (! is_array($data)) {
            return $data;
        }

        $left = 0;

        if (array_is_list($data) && count($data) > self::MAX_ITEMS) {
            $left = count($data) - self::MAX_ITEMS;
            $data = array_slice($data, 0, self::MAX_ITEMS);
        }

        if ($hideCosts) {
            $data = array_filter($data, fn (int|string $key): bool => ! $this->isCost((string) $key), ARRAY_FILTER_USE_KEY);
        }

        $short = array_filter(
            array_map(fn (mixed $value): mixed => $this->shorten($value, $images, $hideCosts), $data),
            fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [],
        );

        return $left ? [...array_values($short), "[{$left} more not shown]"] : $short;
    }
}
