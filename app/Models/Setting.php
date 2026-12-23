<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected $hidden = ['value'];

    /** Encrypted with APP_KEY. Null when the key has changed since the value was saved. */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: function (?string $encrypted): ?string {
                try {
                    return $encrypted === null ? null : Crypt::decryptString($encrypted);
                } catch (DecryptException) {
                    return null;
                }
            },
            set: fn (?string $value): ?string => $value === null ? null : Crypt::encryptString($value),
        );
    }

    /** Whether something is saved that the current APP_KEY cannot open. */
    public static function hasUnreadable(): bool
    {
        return static::whereNotNull('value')->get()->contains(fn (self $setting): bool => $setting->value === null);
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::find($key)?->value ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        if ($value === null || $value === '') {
            static::whereKey($key)->delete();

            return;
        }

        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
