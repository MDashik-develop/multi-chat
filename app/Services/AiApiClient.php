<?php

namespace App\Services;

use App\Enums\ParameterType;
use App\Models\AiApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Describes the owner's APIs to the AI, and calls them on its behalf. */
class AiApiClient
{
    private const MAX_ITEMS = 10;

    private const MAX_TEXT = 400;

    private const MAX_RESULT = 8000;

    private const MAX_JSON = 4000;

    private const PLACING = ' This places something for real, such as an order. Call it only after you told the customer exactly what will be placed (items, size or colour, quantity, prices, delivery charge, total, name, phone and address) and their latest message clearly agrees. Use only details the customer gave and ids from function results, and ask for whatever is missing. Say it was placed only if the result says so, and then give its number. If they want a second one shortly after, use [HANDOFF].';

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
                'description' => $parameter['meaning'].($parameter['type'] === ParameterType::Json->value ? ' (write it as JSON text)' : ''),
                'enum' => $parameter['type'] === ParameterType::Choice->value ? AiApi::choices($parameter) : null,
            ]);

            if ($parameter['required']) {
                $required[] = $key;
            }
        }

        return ['type' => 'function', 'function' => [
            'name' => $this->functionName($api),
            'description' => "{$api->name}: {$api->purpose}".($api->places() ? self::PLACING : '').$this->legend($api),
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
            $request = Http::acceptJson()->connectTimeout(4)->timeout($api->places() ? 25 : 10)->withoutRedirecting();

            if ($api->header_name && $api->header_value) {
                $request = $request->withHeaders([$api->header_name => $api->header_value]);
            }

            $response = $api->places() ? $this->post($request, $api, $url, $query) : $request->get($url, $query);
        } catch (ConnectionException) {
            throw new AiException("“{$api->name}” API-র সাথে যোগাযোগ করা যায়নি।");
        }

        if ($api->places() && $this->isRefusal($response)) {
            throw new AiRefusedException("“{$api->name}” API নেয়নি (HTTP {$response->status()}). ".($response->status() === 401 ? 'Signature-এর গোপন key ঠিক আছে কি না দেখুন। ' : '').$this->reason($response));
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

    /** @param array<string, string> $values */
    private function post(PendingRequest $request, AiApi $api, string $url, array $values): Response
    {
        foreach ($api->parameters as $parameter) {
            if ($parameter['type'] === ParameterType::Json->value && isset($values[$parameter['name']])) {
                $values[$parameter['name']] = json_decode($values[$parameter['name']], true);
            }
        }

        $body = (string) json_encode((object) $values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // Signed over the exact bytes that are sent.
        if ($api->signing_secret) {
            $time = (string) now()->timestamp;
            $request = $request->withHeaders(['X-Timestamp' => $time, 'X-Signature' => hash_hmac('sha256', $time.':'.$body, $api->signing_secret)]);
        }

        return $request->withBody($body, 'application/json')->post($url);
    }

    /** Some shops say no with a normal status. */
    private function isRefusal(Response $response): bool
    {
        return $response->clientError() || $response->redirect()
            || ($response->successful() && (in_array($response->json('status'), ['error', 'failed', 'fail', false], true) || $response->json('success') === false));
    }

    private function reason(Response $response): string
    {
        $reasons = [$response->json('message'), ...Arr::flatten(Arr::wrap($response->json('errors')))];

        return Str::limit(implode(' ', array_unique(array_filter($reasons, is_string(...)))), 400);
    }

    /** What the AI gets to see: the described fields, or everything. */
    public function present(AiApi $api, mixed $data, AiImages $images): string
    {
        $paths = array_column($api->fields ?? [], 'path');

        if ($paths !== []) {
            $data = $this->pick($data, $paths);
        }

        $short = $this->shorten($data, $images);
        $prices = array_filter($api->fields ?? [], fn (array $field): bool => $field['kind'] === 'price');
        $images->learnFrom($short, array_values(array_map(fn (array $field): string => Str::afterLast($field['path'], '.'), $prices)));

        if ($short === [] || $short === null) {
            return '{"result":"Nothing found"}';
        }

        return Str::limit((string) json_encode($short, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), self::MAX_RESULT, ' [cut]');
    }

    /**
     * Every kind of value in a result, so the owner can pick from a list instead of typing paths.
     *
     * @return list<array{path: string, sample: string, kind: string}>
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
            $value = $this->clean($api, $parameter, $arguments[$key] ?? null);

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
    private function clean(AiApi $api, array $parameter, mixed $value): ?string
    {
        if (is_array($value) && $value !== [] && $parameter['type'] === ParameterType::Json->value) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE); // some models send the list itself
        }

        if ($value === null || $value === '' || is_array($value)) {
            return null;
        }

        $clean = match (ParameterType::from($parameter['type'])) {
            ParameterType::Number => is_numeric($value) ? (string) ($value + 0) : null,
            ParameterType::YesNo => match (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)) {
                true => '1', false => '0', null => null,
            },
            ParameterType::Choice => in_array((string) $value, AiApi::choices($parameter), true) ? (string) $value : null,
            ParameterType::Json => mb_strlen((string) $value) <= self::MAX_JSON && is_array(json_decode((string) $value, true)) ? (string) $value : null,
            default => Str::limit(trim((string) $value), $api->places() ? 1000 : 200, ''),
        };

        return $clean ?? throw new AiException("“{$parameter['name']}”-এর মান ঠিক নেই।");
    }

    /** Shops return far more than an answer needs, and every word costs money. */
    private function shorten(mixed $data, AiImages $images): mixed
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

        $short = array_filter(
            array_map(fn (mixed $value): mixed => $this->shorten($value, $images), $data),
            fn (mixed $value): bool => $value !== null && $value !== '' && $value !== [],
        );

        return $left ? [...array_values($short), "[{$left} more not shown]"] : $short;
    }
}
