<?php

namespace App\Http\Controllers;

use App\Channels\ChannelException;
use App\Channels\Channels;
use App\Enums\Channel;
use App\Models\Conversation;
use App\Models\Setting;
use App\Services\SettingFields;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public function edit()
    {
        $webhook = $this->webhook();
        $sections = SettingFields::sections();
        $saved = Setting::all()->pluck('value', 'key');
        $fields = collect($sections)->flatMap(fn ($section) => $section['fields']);

        return view('settings', [
            'sections' => $sections,
            // Secrets never go back to the browser, only whether they exist.
            'isSet' => $fields->map(fn ($field, $key) => $saved->has($key)),
            'values' => $fields->reject(fn ($field) => $field['secret'])->map(fn ($field, $key) => $saved->get($key)),
            'webhook' => $webhook,
            'connected' => collect(Channel::cases())->mapWithKeys(fn ($c) => [$c->value => $saved->get('connected_'.$c->value)]),
            'demoCount' => Conversation::where('is_demo', true)->count(),
        ]);
    }

    public function guide()
    {
        return view('guide', ['webhook' => $this->webhook()]);
    }

    /** The two values Meta's dashboard asks for. The token is made on first use. */
    private function webhook(): array
    {
        if (! Setting::get('webhook_verify_token')) {
            Setting::put('webhook_verify_token', Str::random(40));
        }

        $base = Setting::get('public_url');

        return [
            'Callback URL' => $base ? rtrim($base, '/').'/webhooks/meta' : null,
            'Verify token' => Setting::get('webhook_verify_token'),
        ];
    }

    public function update(Request $request, string $section)
    {
        $fields = SettingFields::sections()[$section]['fields'] ?? abort(404);

        $rules = [];
        foreach ($fields as $key => $field) {
            $rules[$key] = ['nullable', 'string', 'max:4000', ...($field['rules'] ?? [])];
        }
        $data = $request->validate($rules, [
            'public_url.*' => 'Public URL অবশ্যই https:// দিয়ে শুরু হতে হবে।',
            'graph_version.*' => 'Version এভাবে লিখুন: v27.0',
            '*.regex' => 'এখানে শুধু সংখ্যা হবে।',
        ]);

        foreach ($fields as $key => $field) {
            $value = trim((string) ($data[$key] ?? ''));

            // The page cannot show a saved secret, so an empty box means "keep it".
            if ($field['secret'] && $value === '' && ! $request->boolean("clear.$key")) {
                continue;
            }

            Setting::put($key, $value);
        }

        Setting::put('connected_'.$section, null);

        return redirect()->to(route('settings').'#'.$section)->with('ok', 'সেভ হয়েছে।');
    }

    public function connect(Channel $channel, Channels $channels)
    {
        $back = redirect()->to(route('settings').'#'.$channel->value);
        $driver = $channels->driver($channel);

        try {
            $name = $driver->test();
            $driver->subscribe();
        } catch (ChannelException $e) {
            Setting::put('connected_'.$channel->value, null);

            return $back->withErrors([$channel->value => $e->getMessage()]);
        }

        Setting::put('connected_'.$channel->value, $name);

        return $back->with('ok', $channel->label().' কানেক্ট হয়েছে: '.$name);
    }
}
