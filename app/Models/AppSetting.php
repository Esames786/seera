<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key / value store for business rules an administrator changes from a screen
 * (attendance pay rules first). Values are JSON; missing keys fall back to the
 * default the caller passes, so a fresh database behaves like the shipped defaults.
 */
class AppSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value', 'updated_by'];

    /** @var array<string, mixed> per-request cache */
    private static array $cache = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (! array_key_exists($key, self::$cache)) {
            self::$cache[$key] = static::query()->find($key)?->value;
        }

        return self::$cache[$key] ?? $default;
    }

    public static function put(string $key, mixed $value, ?int $userId = null): static
    {
        $setting = static::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
        self::$cache[$key] = $setting->value;

        return $setting;
    }

    public static function forget(string $key): void
    {
        static::query()->whereKey($key)->delete();
        unset(self::$cache[$key]);
    }

    public static function flushCache(): void
    {
        self::$cache = [];
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
