<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AvatarController extends Controller
{
    public function __invoke(Conversation $conversation): BinaryFileResponse
    {
        abort_unless($conversation->avatar_path && Storage::exists($conversation->avatar_path), 404);

        return response()->file(Storage::path($conversation->avatar_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
