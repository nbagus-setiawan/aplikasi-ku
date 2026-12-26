<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class Pengaturan extends Model
{
    use HasFactory;

    protected $table = 'pengaturans';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Ambil nilai pengaturan berdasarkan key dengan fallback nilai default.
     */
    public static function get(string $key, ?string $default = null): ?string
    {
        $all = static::getAllKeyValues();
        if (array_key_exists($key, $all) && $all[$key] !== null) {
            return $all[$key];
        }

        return $default;
    }

    /**
     * Simpan atau perbarui nilai pengaturan berdasarkan key.
     */
    public static function set(string $key, ?string $value): self
    {
        $record = static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
        \Illuminate\Support\Facades\Cache::forget('pengaturan_all_kv');

        return $record;
    }

    /**
     * Ambil semua pengaturan dalam bentuk array key-value (cached).
     */
    public static function getAllKeyValues(): array
    {
        try {
            return \Illuminate\Support\Facades\Cache::rememberForever('pengaturan_all_kv', function () {
                return static::pluck('value', 'key')->toArray();
            });
        } catch (Throwable) {
            return [];
        }
    }
}
