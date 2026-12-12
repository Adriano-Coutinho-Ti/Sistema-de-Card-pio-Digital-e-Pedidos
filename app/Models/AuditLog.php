<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use LogicException;

/** Quem fez o quê no painel da plataforma. Só se acrescenta. Nunca guardar segredos em details. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $refuse = fn () => throw new LogicException('Registros de auditoria não podem ser alterados nem apagados.');

        static::updating($refuse);
        static::deleting($refuse);
    }

    public static function record(Request $request, string $action, array $details = [], ?int $storeId = null): void
    {
        (new static)->forceFill([
            'user_id' => $request->user()->id,
            'action' => $action,
            'store_id' => $storeId,
            'details' => $details,
            'ip' => $request->ip(),
        ])->save();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
