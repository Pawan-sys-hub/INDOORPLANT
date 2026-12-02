<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static ?array $memo = null;

    /** All settings, loaded once per request and cached between requests. */
    protected static function allSettings(): array
    {
        return static::$memo ??= Cache::rememberForever('settings.all', fn () => static::pluck('value', 'key')->toArray());
    }

    public static function get(string $key, $default = null)
    {
        $value = static::allSettings()[$key] ?? null;
        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set(string $key, $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
        static::$memo = null;
    }
}
