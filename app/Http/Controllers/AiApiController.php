<?php

namespace App\Http\Controllers;

use App\Enums\ParameterType;
use App\Models\AiApi;
use App\Services\AiApiClient;
use App\Services\AiException;
use App\Services\AiImages;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AiApiController extends Controller
{
    public function create(): View
    {
        return view('ai-api', ['api' => new AiApi(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $api = AiApi::create($this->validateApi($request));

        return redirect()->route('ai.apis.edit', $api)->with('ok', 'API যোগ হয়েছে। এবার নিচে চালিয়ে দেখুন।');
    }

    public function edit(AiApi $api): View
    {
        return view('ai-api', ['api' => $api]);
    }

    public function update(Request $request, AiApi $api): RedirectResponse
    {
        $data = $this->validateApi($request);

        // The page cannot show a saved key, so an empty box means "keep it".
        if ($data['header_value'] === null && $data['header_name'] !== null && ! $request->boolean('clear_header')) {
            unset($data['header_value']);
        }

        if (($data['signing_secret'] ?? null) === null && ! $request->boolean('clear_signing')) {
            unset($data['signing_secret']);
        }

        $api->update($data);

        return redirect()->route('ai.apis.edit', $api)->with('ok', 'সেভ হয়েছে।');
    }

    public function destroy(AiApi $api): RedirectResponse
    {
        $api->delete();

        return redirect()->to(route('ai').'#apis')->with('ok', 'API মুছে ফেলা হয়েছে।');
    }

    public function test(Request $request, AiApi $api, AiApiClient $client): RedirectResponse
    {
        $data = $request->validate(['values' => 'array', 'values.*' => 'nullable|string|max:4000']);
        $back = redirect()->to(route('ai.apis.edit', $api).'#test')->withInput();

        try {
            $raw = $client->fetch($api, $data['values'] ?? []);
            $result = $client->present($api, $raw, new AiImages);
        } catch (AiException $e) {
            return $back->withErrors(['test' => $e->getMessage()]);
        }

        $readable = json_encode(json_decode($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        // A very long result was cut, and is no longer valid JSON.
        return $back->with('result', $readable === 'null' ? $result : $readable)->with('found', $client->fieldsIn($raw));
    }

    /** @return array<string, mixed> */
    private function validateApi(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'purpose' => 'required|string|max:1000',
            'method' => 'sometimes|in:GET,POST',
            'url' => ['required', 'string', 'max:500', 'starts_with:https://', 'not_regex:/[?#\s]/'],
            'header_name' => ['nullable', 'required_with:header_value', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'header_value' => ['nullable', 'string', 'max:2000', 'not_regex:/[\r\n]/'],
            'signing_secret' => 'nullable|string|max:500',
            'parameters' => 'array|max:20',
            'parameters.*.name' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9_.\-\[\]]+$/', 'distinct'],
            'parameters.*.type' => ['required', Rule::enum(ParameterType::class)],
            'parameters.*.meaning' => 'nullable|required_unless:parameters.*.type,fixed|string|max:500',
            'parameters.*.choices' => 'nullable|required_if:parameters.*.type,choice|string|max:1000',
            'parameters.*.value' => 'nullable|required_if:parameters.*.type,fixed|string|max:1000',
            'fields' => 'array|max:60',
            'fields.*.path' => ['required', 'string', 'max:200', 'regex:/^[^\s.]+(\.[^\s.]+)*$/', 'distinct'],
            'fields.*.kind' => 'required|in:data,image,price',
            'fields.*.meaning' => 'required|string|max:300',
        ], [
            'url.*' => 'URL https:// দিয়ে শুরু হবে, আর ? চিহ্নের পরের অংশ থাকবে না। ওগুলো নিচে query হিসেবে যোগ করুন।',
            'header_name.*' => 'Header-এর নাম দিন, যেমন Authorization।',
            'parameters.*.name.distinct' => 'একই নামের query দুইবার আছে।',
            'parameters.*.name.*' => 'প্রতিটা query-র নাম দিন, ইংরেজিতে আর ফাঁকা জায়গা ছাড়া।',
            'parameters.*.meaning.*' => 'প্রতিটা query-র মানে লিখুন, না হলে AI বুঝবে না কখন কী বসাতে হবে।',
            'parameters.*.choices.*' => 'তালিকার মানগুলো কমা দিয়ে লিখুন।',
            'fields.*.path.distinct' => 'একই তথ্য দুইবার আছে।',
            'fields.*.path.required' => 'তথ্যের নাম লিখুন, যেমন data.*.title',
            'fields.*.path.regex' => 'তথ্যের নাম ঠিক নেই। শেষে ডট বা ভেতরে ফাঁকা জায়গা থাকবে না, যেমন data.*.title',
            'fields.*.meaning.*' => 'প্রতিটা তথ্যের মানে লিখুন, যেমন: প্রোডাক্টের নাম।',
            'parameters.*.value.*' => 'সবসময় একই মান হলে মানটা লিখুন।',
        ]);

        $data['parameters'] = array_values(array_map(fn (array $row, int|string $i): array => [
            'name' => $row['name'],
            'type' => $row['type'],
            'meaning' => $row['meaning'] ?? null,
            'choices' => $row['choices'] ?? null,
            'value' => $row['value'] ?? null,
            'required' => $request->boolean("parameters.$i.required"),
        ], $data['parameters'] ?? [], array_keys($data['parameters'] ?? [])));

        $missing = array_diff($this->placeholders($data['url']), array_column($data['parameters'], 'name'));

        if ($missing !== []) {
            throw ValidationException::withMessages(['url' => 'URL-এ {'.reset($missing).'} আছে, কিন্তু এই নামের query নিচে নেই।']);
        }

        return [
            ...Arr::except($data, ['method', 'signing_secret']),
            // Absent until the database is updated.
            ...(Schema::hasColumn('ai_apis', 'method') ? ['method' => $data['method'] ?? 'GET', 'signing_secret' => $data['signing_secret'] ?? null] : []),
            'fields' => array_values($data['fields'] ?? []) ?: null,
            'header_name' => $data['header_name'] ?? null,
            'header_value' => $data['header_value'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /** @return list<string> */
    private function placeholders(string $url): array
    {
        preg_match_all('/\{([^{}]+)\}/', $url, $matches);

        return $matches[1];
    }
}
