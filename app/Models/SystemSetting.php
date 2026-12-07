<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            if (!Schema::hasTable('system_settings')) {
                return $default;
            }
            $row = static::where('key', $key)->first();
            return $row ? $row->value : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function getInt(string $key, int $default): int
    {
        $val = static::getValue($key);
        return ($val !== null && is_numeric($val)) ? (int) $val : $default;
    }

    public static function setValue(string $key, string|int|null $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value !== null ? (string) $value : null]
        );
    }

    public static function inventoryParameters(): array
    {
        return [
            'expiring_soon_days'             => static::getInt('expiring_soon_days', 90),
            'default_reorder_level'          => static::getInt('default_reorder_level', 10),
            'default_request_limit'          => static::getInt('default_request_limit', 5),
            'medicine_request_cooldown_days' => static::getInt('medicine_request_cooldown_days', 1),
            'inactive_account_days'          => static::getInt('inactive_account_days', 30),
            'inactivity_warning_days'        => static::getInt('inactivity_warning_days', 7),
        ];
    }
}
