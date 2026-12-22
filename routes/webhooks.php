<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\WebhookController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::get('/webhooks/meta', [WebhookController::class, 'verify']);
Route::post('/webhooks/meta', [WebhookController::class, 'receive'])->name('webhooks.meta');

// Short-lived signed links from which Messenger and Instagram fetch the images we send.
Route::get('/m/{message}', [MediaController::class, 'public'])->middleware(['signed:relative', SubstituteBindings::class])->name('media.public');
