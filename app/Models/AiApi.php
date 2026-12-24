<?php

namespace App\Models;

use App\Enums\ParameterType;
use App\Support\SettingsEncrypter;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * An address of the owner's shop where the AI may look things up. Read only: it is
 * always called with GET.
 *
 * @property list<array{path: string, kind: string, meaning: string}>|null $fields What parts of the result mean. When given, the AI sees nothing else.
 *
 * @phpstan-type Parameter array{name: string, type: string, meaning: ?string, choices: ?string, value: ?string, required: bool}
 */
class AiApi extends Model
{
    protected $fillable = ['name', 'purpose', 'url', 'header_name', 'header_value', 'parameters', 'fields', 'is_active'];

    protected $hidden = ['header_value', 'parameters'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'fields' => 'array'];
    }

    protected function headerValue(): Attribute
    {
        return Attribute::make(
            get: fn (?string $locked): ?string => $locked === null ? null : app(SettingsEncrypter::class)->decrypt($locked),
            set: fn (?string $value): ?string => $value === null ? null : app(SettingsEncrypter::class)->encrypt($value),
        );
    }

    /** @return Attribute<list<Parameter>, list<Parameter>> */
    protected function parameters(): Attribute
    {
        return Attribute::make(
            get: fn (?string $locked): array => $locked === null ? [] : (json_decode(app(SettingsEncrypter::class)->decrypt($locked) ?? '[]', true) ?: []),
            set: fn (array $value): string => app(SettingsEncrypter::class)->encrypt(json_encode($value)),
        );
    }

    /**
     * The parameters the AI fills in, keyed by a name every provider accepts.
     * Fixed ones stay out, so the AI never learns their values.
     *
     * @return array<string, Parameter>
     */
    public function askable(): array
    {
        $askable = [];

        foreach ($this->parameters as $index => $parameter) {
            if ($parameter['type'] === ParameterType::Fixed->value) {
                continue;
            }

            $key = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $parameter['name']), '_') ?: 'value';
            $askable[isset($askable[$key]) ? $key.'_'.$index : $key] = $parameter;
        }

        return $askable;
    }

    /** @return list<string> */
    public static function choices(array $parameter): array
    {
        return array_values(array_filter(array_map(trim(...), explode(',', (string) ($parameter['choices'] ?? ''))), fn (string $choice): bool => $choice !== ''));
    }
}
