<?php

namespace App\Http\Controllers;

use App\Enums\Channel;
use App\Models\Conversation;
use App\Services\Inbox;
use App\Services\QueueAfterResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Practice conversations, so the inbox can be tried before Meta is connected. */
class DemoController extends Controller
{
    public function store(Request $request, Inbox $inbox, QueueAfterResponse $queue)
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
        $queue->schedule();

        return redirect()->route('chat', $conversation);
    }

    public function destroy(Inbox $inbox)
    {
        foreach (Conversation::where('is_demo', true)->get() as $conversation) {
            $inbox->delete($conversation);
        }

        return redirect()->route('settings')->with('ok', 'সব demo চ্যাট মুছে ফেলা হয়েছে।');
    }
}
