<?php

namespace App\Http\Controllers;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Services\Inbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Practice conversations, so the inbox can be tried before Meta is connected. */
class DemoController extends Controller
{
    public function store(Request $request, Inbox $inbox)
    {
        $data = $request->validate([
            'channel' => ['required', Rule::enum(Channel::class)],
            'name' => 'required|string|max:100',
            'body' => 'required|string|max:1000',
        ]);

        $conversation = $inbox->conversation(
            Channel::from($data['channel']),
            'demo.'.hash('sha256', Str::lower($data['name'])),
            ['name' => $data['name'], 'is_demo' => true],
        );
        $inbox->record($conversation, 'in', 'demo.'.Str::uuid(), now(), ['type' => 'text', 'body' => $data['body']]);

        return redirect()->route('chat', $conversation);
    }

    public function destroy()
    {
        foreach (Conversation::where('is_demo', true)->get() as $conversation) {
            Storage::deleteDirectory('media/'.$conversation->id);
            $conversation->delete();
        }

        return redirect()->route('settings')->with('ok', 'সব demo চ্যাট মুছে ফেলা হয়েছে।');
    }
}
