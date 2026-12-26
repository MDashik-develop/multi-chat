<?php

namespace App\Http\Controllers;

use App\Enums\AiProvider;
use App\Enums\Channel;
use App\Models\AiApi;
use App\Models\AiInstruction;
use App\Models\Setting;
use App\Services\AiAssistant;
use App\Services\AiException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AiController extends Controller
{
    public function edit(AiAssistant $assistant): View
    {
        return view('ai', [
            'isEnabled' => Setting::get('ai_enabled') === '1',
            'active' => $assistant->provider(),
            'selectedChannels' => $assistant->channels(),
            'instructions' => AiInstruction::orderBy('id')->get(),
            'apis' => AiApi::orderBy('id')->get(),
            'lastRun' => Setting::get('ai_last_run'),
            'waitingJobs' => Queue::size(),
            'lastFailure' => ($failed = DB::table('failed_jobs')->where('payload', 'like', '%ReplyWithAi%')->orderByDesc('id')->first())
                ? Carbon::parse($failed->failed_at)->timezone(config('app.display_timezone'))->format('d/m/Y g:i A').': '.Str::limit(Str::before($failed->exception, "\n"), 250)
                : null,
            'lastError' => Setting::get('ai_last_error'),
            // Keys never go back to the browser, only whether they exist.
            'providers' => collect(AiProvider::cases())->map(fn (AiProvider $provider): array => [
                'provider' => $provider,
                'url' => Setting::get("ai_{$provider->value}_url") ?? $provider->defaultUrl(),
                'model' => Setting::get("ai_{$provider->value}_model") ?? $provider->defaultModel(),
                'hasKey' => Setting::get("ai_{$provider->value}_key") !== null,
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => 'sometimes|boolean',
            'provider' => ['required', Rule::enum(AiProvider::class)],
            'channels' => 'array',
            'channels.*' => [Rule::enum(Channel::class)],
            'url' => 'array',
            'url.*' => 'nullable|url:https|max:255',
            'model' => 'array',
            'model.*' => 'nullable|string|max:100',
            'key' => 'array',
            'key.*' => 'nullable|string|max:500',
        ], ['url.*' => 'AI-এর URL অবশ্যই https:// দিয়ে শুরু হতে হবে।']);

        foreach (AiProvider::cases() as $provider) {
            $name = $provider->value;
            Setting::put("ai_{$name}_url", trim((string) ($data['url'][$name] ?? '')));
            Setting::put("ai_{$name}_model", trim((string) ($data['model'][$name] ?? '')));

            // The page cannot show a saved key, so an empty box means "keep it".
            if (filled($data['key'][$name] ?? null)) {
                Setting::put("ai_{$name}_key", trim($data['key'][$name]));
            } elseif ($request->boolean("clear.$name")) {
                Setting::put("ai_{$name}_key", null);
            }
        }

        $enabled = $request->boolean('enabled');
        $channels = $data['channels'] ?? [];
        Setting::put('ai_provider', $data['provider']);
        Setting::put('ai_channels', implode(',', $channels));
        Setting::put('ai_last_error', null);
        Setting::put('ai_enabled', null);

        if ($enabled) {
            $this->ensureReady(AiProvider::from($data['provider']), $channels);
            Setting::put('ai_enabled', '1');
        }

        return redirect()->route('ai')->with('ok', $enabled ? 'সেভ হয়েছে। AI এখন চালু।' : 'সেভ হয়েছে। AI এখন বন্ধ।');
    }

    /** @param list<string> $channels */
    private function ensureReady(AiProvider $provider, array $channels): void
    {
        $missing = array_filter([
            Setting::get("ai_{$provider->value}_key") === null ? $provider->label().'-এর API key' : null,
            $channels === [] ? 'অন্তত একটা চ্যানেল' : null,
            AiInstruction::where('is_active', true)->doesntExist() ? 'অন্তত একটা চালু নির্দেশনা' : null,
        ]);

        if ($missing !== []) {
            throw ValidationException::withMessages(['enabled' => 'বাকি সব সেভ হয়েছে, কিন্তু AI চালু হয়নি। এখনো লাগবে: '.implode(', ', $missing).'।']);
        }
    }

    public function tryOut(Request $request, AiAssistant $assistant): RedirectResponse
    {
        $data = $request->validate(['question' => 'required|string|max:1000']);
        $back = redirect()->to(route('ai').'#try')->withInput();
        set_time_limit(180);

        try {
            $answer = $assistant->tryOut($data['question']);
        } catch (AiException $e) {
            return $back->withErrors(['question' => $e->getMessage()]);
        }

        return $back->with('answer', $answer->text)->with('needsPerson', $answer->needsPerson)->with('lookups', $answer->lookups)->with('images', array_column($answer->images, 'url'));
    }

    public function storeInstruction(Request $request): RedirectResponse
    {
        AiInstruction::create([...$this->validateInstruction($request), 'is_active' => true]);

        return redirect()->to(route('ai').'#instructions')->with('ok', 'নির্দেশনা যোগ হয়েছে।');
    }

    public function updateInstruction(Request $request, AiInstruction $instruction): RedirectResponse
    {
        $instruction->update([...$this->validateInstruction($request), 'is_active' => $request->boolean('is_active')]);

        return redirect()->to(route('ai').'#instructions')->with('ok', 'নির্দেশনা সেভ হয়েছে।');
    }

    public function destroyInstruction(AiInstruction $instruction): RedirectResponse
    {
        $instruction->delete();

        return redirect()->to(route('ai').'#instructions')->with('ok', 'নির্দেশনা মুছে ফেলা হয়েছে।');
    }

    /** @return array{title: string, body: string} */
    private function validateInstruction(Request $request): array
    {
        return $request->validate(['title' => 'required|string|max:100', 'body' => 'required|string|max:10000']);
    }
}
