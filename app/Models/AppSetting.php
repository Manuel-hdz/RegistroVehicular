<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Ajustes generales del sistema que cambia el superadministrador desde la pantalla. */
class AppSetting extends Model
{
    public const CHAT_ENABLED = 'chat_enabled';

    public const ASSISTANT_ENABLED = 'assistant_enabled';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key, ?string $default = null): ?string
    {
        return Cache::remember('app_setting.'.$key, 300, fn () => self::query()->find($key)?->value) ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('app_setting.'.$key);
    }

    /** El chat arranca apagado: lo enciende el superadministrador. */
    public static function chatEnabled(): bool
    {
        return self::get(self::CHAT_ENABLED, '0') === '1';
    }

    /** El asistente con IA también arranca apagado y necesita la clave de la API en el .env. */
    public static function assistantEnabled(): bool
    {
        return filled(config('services.anthropic.key')) && self::get(self::ASSISTANT_ENABLED, '0') === '1';
    }
}
