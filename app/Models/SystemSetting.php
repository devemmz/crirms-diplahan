<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['setting_key', 'setting_value', 'setting_group', 'description'])]
class SystemSetting extends Model
{
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::query()->where('setting_key', $key)->value('setting_value') ?? $default;
    }

    public static function setValue(string $key, ?string $value, string $group = 'general', ?string $description = null): void
    {
        static::query()->updateOrCreate(
            ['setting_key' => $key],
            array_filter([
                'setting_value' => $value,
                'setting_group' => $group,
                'description' => $description,
            ], fn (mixed $item): bool => $item !== null)
        );
    }
}
