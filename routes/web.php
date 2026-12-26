<?php

use App\Http\Controllers\AiApiController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// Public: Meta requires both links before an app can be published.
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/data-deletion', [LegalController::class, 'deletion'])->name('data-deletion');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/', [InboxController::class, 'index'])->name('inbox');
    Route::get('/poll', [InboxController::class, 'poll'])->name('inbox.poll');
    Route::get('/chat/{conversation}', [InboxController::class, 'show'])->name('chat');
    Route::post('/chat/{conversation}/messages', [InboxController::class, 'send'])->name('chat.send');
    Route::post('/chat/{conversation}/messages/{message}/reaction', [InboxController::class, 'react'])->scopeBindings()->name('chat.react');
    Route::post('/chat/{conversation}/typing', [InboxController::class, 'typing'])->middleware('throttle:30,1')->name('chat.typing');
    Route::patch('/chat/{conversation}', [InboxController::class, 'update'])->name('chat.update');
    Route::get('/avatar/{conversation}', AvatarController::class)->name('avatar');
    Route::get('/media/{message}', [MediaController::class, 'show'])->name('media');

    Route::middleware('can:admin')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'show'])->name('dashboard');
        Route::patch('/dashboard', [DashboardController::class, 'update'])->name('dashboard.update');
        Route::delete('/chat/{conversation}', [InboxController::class, 'destroy'])->name('chat.destroy');
        Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
        Route::get('/guide', [SettingsController::class, 'guide'])->name('guide');
        Route::put('/settings/{section}', [SettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/{channel}/connect', [SettingsController::class, 'connect'])->name('settings.connect');

        Route::post('/settings/whatsapp/register', [SettingsController::class, 'registerNumber'])->name('settings.register');

        Route::post('/update-database', [SettingsController::class, 'updateDatabase'])->name('database.update');

        Route::get('/ai', [AiController::class, 'edit'])->name('ai');
        Route::get('/ai/usage', AiUsageController::class)->name('ai.usage');
        Route::put('/ai', [AiController::class, 'update'])->name('ai.update');
        Route::post('/ai/try', [AiController::class, 'tryOut'])->middleware('throttle:20,1')->name('ai.try');
        Route::post('/ai/instructions', [AiController::class, 'storeInstruction'])->name('ai.instructions.store');
        Route::put('/ai/instructions/{instruction}', [AiController::class, 'updateInstruction'])->name('ai.instructions.update');
        Route::delete('/ai/instructions/{instruction}', [AiController::class, 'destroyInstruction'])->name('ai.instructions.destroy');

        Route::get('/ai/apis/create', [AiApiController::class, 'create'])->name('ai.apis.create');
        Route::post('/ai/apis', [AiApiController::class, 'store'])->name('ai.apis.store');
        Route::get('/ai/apis/{api}', [AiApiController::class, 'edit'])->name('ai.apis.edit');
        Route::put('/ai/apis/{api}', [AiApiController::class, 'update'])->name('ai.apis.update');
        Route::delete('/ai/apis/{api}', [AiApiController::class, 'destroy'])->name('ai.apis.destroy');
        Route::post('/ai/apis/{api}/test', [AiApiController::class, 'test'])->middleware('throttle:30,1')->name('ai.apis.test');

        Route::post('/demo', [DemoController::class, 'store'])->name('demo.store');
        Route::delete('/demo', [DemoController::class, 'destroy'])->name('demo.destroy');

        Route::get('/team', [TeamController::class, 'index'])->name('team');
        Route::post('/team', [TeamController::class, 'store'])->name('team.store');
        Route::patch('/team/{user}', [TeamController::class, 'update'])->name('team.update');
    });
});
