<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

/**
 * Locks saved credentials with a key of their own. The key is made on first use and
 * kept in the storage folder, so replacing .env or APP_KEY never costs anyone their tokens.
 */
class SettingsEncrypter
{
    private const CIPHER = 'aes-256-cbc';

    public function encrypt(string $value): string
    {
        return $this->encrypter()->encryptString($value);
    }

    public function decrypt(string $encrypted): ?string
    {
        try {
            return $this->encrypter()->decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }
    }

    /** Opens values saved by earlier versions, which used APP_KEY. */
    public function decryptWithAppKey(string $encrypted): ?string
    {
        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return null;
        }
    }

    private function encrypter(): Encrypter
    {
        return new Encrypter($this->key(), self::CIPHER);
    }

    private function key(): string
    {
        $path = config('app.settings_key_path') ?? storage_path('app/private/settings.key'); // a stale config cache has no entry

        if (! is_file($path)) {
            $this->createKey($path);
        }

        $key = base64_decode((string) file_get_contents($path), true);

        if ($key === false || ! Encrypter::supported($key, self::CIPHER)) {
            throw new RuntimeException("The settings key in {$path} is damaged. Restore it from a backup, or delete it and enter the credentials again.");
        }

        return $key;
    }

    /** Two first requests may arrive together. link() lets only one key win, and only once it is complete. */
    private function createKey(string $path): void
    {
        $draft = tempnam(dirname($path), 'key');
        file_put_contents($draft, base64_encode(Encrypter::generateKey(self::CIPHER)));
        chmod($draft, 0600);
        @link($draft, $path) || is_file($path) || copy($draft, $path);
        unlink($draft);
    }
}
