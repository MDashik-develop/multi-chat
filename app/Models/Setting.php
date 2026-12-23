<?php

namespace App\Models;

use App\Support\SettingsEncrypter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected $hidden = ['value'];

    /** Null when the key that locked the value is gone. */
    protected function value(): Attribute
    {
        return Attribute::make(
            get: fn (?string $encrypted): ?string => $encrypted === null ? null : app(SettingsEncrypter::class)->decrypt($encrypted),
            set: fn (?string $value): ?string => $value === null ? null : app(SettingsEncrypter::class)->encrypt($value),
        );
    }

    /** Earlier versions locked values with APP_KEY. Moves each to its own key the first time it is read. */
    protected static function booted(): void
    {
        static::retrieved(function (self $setting): void {
            $encrypted = $setting->getRawOriginal('value');

            if ($encrypted === null || $setting->value !== null) {
                return;
            }

            $value = app(SettingsEncrypter::class)->decryptWithAppKey($encrypted);

            if ($value !== null) {
                $setting->value = $value;
                $setting->saveQuietly();
            }
        });
    }

    /** Whether something is saved that can no longer be opened. */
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
