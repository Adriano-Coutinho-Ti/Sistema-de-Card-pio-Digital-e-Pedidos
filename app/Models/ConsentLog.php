<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Trilha de auditoria: só se acrescenta. Para mudar de ideia, grava-se um novo registro. */
class ConsentLog extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = ['terms_privacy', 'marketing_email', 'analytics_cookies', 'marketing_pixels', 'parental_authorization'];

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['granted' => 'boolean', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Registros de consentimento não podem ser alterados nem apagados.');

        static::updating($refuse);
        static::deleting($refuse);
    }
}
