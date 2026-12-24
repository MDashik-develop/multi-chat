<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

/**
 * Shared hosting has no permanent queue worker. Once the response has gone out,
 * the same PHP process works through the waiting jobs. Jobs stay in the database
 * until they succeed, so whatever fails here is retried by the scheduler.
 */
class QueueAfterResponse
{
    public function schedule(): void
    {
        // Without one of these the caller would be kept waiting for the jobs.
        if (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request')) {
            ignore_user_abort(true);
            app()->terminating($this->run(...));
        }
    }

    /**
     * Called while staff have the inbox open: finishes jobs that were cut off, for
     * hosts without a working cron. At most every fifteen seconds.
     */
    public function nudge(): void
    {
        if (Queue::size() > 0 && Cache::add('queue-nudge', true, 15)) {
            $this->schedule();
        }
    }

    public function run(): void
    {
        if (Queue::size() === 0) {
            return;
        }

        set_time_limit(240);
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 25]);
    }
}
