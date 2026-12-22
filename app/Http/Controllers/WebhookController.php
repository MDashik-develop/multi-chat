<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\QueueAfterResponse;
use App\Services\WebhookProcessor;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function verify(Request $request)
    {
        // PHP turns the dots in hub.mode etc. into underscores.
        $expected = Setting::get('webhook_verify_token');

        abort_unless($expected
            && $request->query('hub_mode') === 'subscribe'
            && hash_equals($expected, (string) $request->query('hub_verify_token')), 403);

        return response((string) $request->query('hub_challenge'))->header('Content-Type', 'text/plain');
    }

    public function receive(Request $request, WebhookProcessor $processor, QueueAfterResponse $queue)
    {
        abort_unless($this->signatureIsValid($request), 403);

        // Only database work happens here; downloads and lookups are queued.
        // If it throws, Meta gets a 500 and delivers the event again later.
        $processor->handle($request->json()->all());
        $queue->schedule();

        return response('OK');
    }

    private function signatureIsValid(Request $request): bool
    {
        $secret = Setting::get('meta_app_secret');

        return $secret && hash_equals(
            'sha256='.hash_hmac('sha256', $request->getContent(), $secret),
            (string) $request->header('X-Hub-Signature-256'),
        );
    }
}
