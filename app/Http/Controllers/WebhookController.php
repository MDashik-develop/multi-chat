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
        $signature = (string) $request->header('X-Hub-Signature-256');
        $secrets = [Setting::get('meta_app_secret')];

        // Meta's docs do not say which of the two secrets signs Instagram Login events.
        if ($request->json('object') === 'instagram') {
            $secrets[] = Setting::get('instagram_app_secret');
        }

        foreach (array_filter($secrets) as $secret) {
            if (hash_equals('sha256='.hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
                return true;
            }
        }

        return false;
    }
}
