<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key): ?string
    {
        return static::find($key)?->value;
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function depositPercent(): int
    {
        $value = static::get('deposit_percent');

        return $value === null ? 30 : (int) $value;
    }

    public static function adminInvites(): array
    {
        return array_values(array_filter(explode("\n", (string) static::get('admin_invites'))));
    }

    public static function putAdminInvites(array $emails): void
    {
        static::put('admin_invites', implode("\n", array_unique($emails)));
    }

    public static function holidays(): array
    {
        preg_match_all('/\b\d{4}-\d{2}-\d{2}\b/', (string) static::get('holiday_dates'), $m);

        return array_values(array_unique($m[0]));
    }
}
