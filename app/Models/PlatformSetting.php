<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;

/** Configurações globais. Todo valor é criptografado com a APP_KEY. */
class PlatformSetting extends Model
{
    protected $guarded = ['*'];

    protected $hidden = ['value_encrypted'];

    protected function casts(): array
    {
        return ['value_encrypted' => 'encrypted', 'is_secret' => 'boolean'];
    }

    public static function value(string $key): ?string
    {
        $setting = static::query()->where('key', $key)->first();

        try {
            return $setting?->value_encrypted;
        } catch (DecryptException) {
            return null; // APP_KEY trocada: o valor precisa ser informado de novo
        }
    }

    public static function put(string $key, ?string $value, bool $secret, int $userId): void
    {
        $setting = static::query()->where('key', $key)->first() ?? new static;
        $setting->forceFill(['key' => $key, 'value_encrypted' => $value, 'is_secret' => $secret, 'updated_by' => $userId])->save();
    }

    /** Indicador para a tela: nunca devolve o valor. */
    public static function mask(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return '••••••••'.(mb_strlen($value) >= 8 ? mb_substr($value, -4) : '');
    }
}
