<?php

use App\Channels\ChannelException;
use App\Channels\InstagramDriver;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Str;

Artisan::command('multichat:admin {email} {--name=Admin}', function () {
    $password = Str::password(16, symbols: false);
    User::updateOrCreate(
        ['email' => Str::lower($this->argument('email'))],
        ['name' => $this->option('name'), 'password' => $password, 'is_admin' => true, 'is_active' => true],
    );
    $this->info("Email: {$this->argument('email')}");
    $this->info("Password: {$password}");
})->purpose('Create an admin, or reset an existing one, with a new random password');

Artisan::command('multichat:refresh-instagram', function () {
    if (! Setting::get('instagram_token')) {
        return 0;
    }

    try {
        app(InstagramDriver::class)->refreshToken();
        $this->info('Instagram token refreshed.');
    } catch (ChannelException $e) {
        $this->error($e->getMessage());

        return 1;
    }
})->purpose('Extend the Instagram access token by 60 days');

Schedule::command('multichat:refresh-instagram')->weekly();

// Retries downloads that failed, and does all queue work where no worker is running.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(5);
