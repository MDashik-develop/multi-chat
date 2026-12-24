<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/** Fetches a shop's picture and turns it into a JPEG, the one format every channel accepts. */
class ProductPhoto
{
    private const MAX_BYTES = 10 * 1024 * 1024;

    private const MAX_PIXELS = 25_000_000;

    private const MAX_EDGE = 1600;

    /** Null when the picture cannot be used. */
    public function fetch(string $url): ?string
    {
        if (! str_starts_with($url, 'https://')) {
            return null;
        }

        try {
            $response = Http::connectTimeout(4)->timeout(10)->withoutRedirecting()->get($url);
        } catch (ConnectionException) {
            return null;
        }

        return $response->successful() ? $this->toJpeg($response->body()) : null;
    }

    private function toJpeg(string $bytes): ?string
    {
        // Size first: a small file can unpack into more memory than the server has.
        $size = strlen($bytes) <= self::MAX_BYTES ? @getimagesizefromstring($bytes) : false;

        if (! $size || $size[0] * $size[1] > self::MAX_PIXELS) {
            return null;
        }

        $picture = @imagecreatefromstring($bytes);

        if (! $picture instanceof GdImage) {
            return null;
        }

        $scale = min(1, self::MAX_EDGE / max($size[0], $size[1]));
        [$width, $height] = [max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale))];
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // JPEG has no transparency
        imagecopyresampled($canvas, $picture, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);

        ob_start();
        imagejpeg($canvas, null, 85);

        return ob_get_clean() ?: null;
    }
}
