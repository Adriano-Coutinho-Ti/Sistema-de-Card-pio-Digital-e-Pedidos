<?php

namespace App\Models\Concerns;

use App\Models\Scopes\StoreScope;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Todo model com dados de uma loja (coluna tenant_id) deve usar este trait. */
trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope(new StoreScope);

        static::creating(function ($model) {
            $current = app(CurrentStore::class)->id();

            if ($current === null) {
                // Fora de uma requisição de loja (seed, job), o tenant_id precisa vir explícito.
                if ($model->tenant_id === null) {
                    throw new LogicException('Registro de loja sem tenant_id.');
                }

                return;
            }

            if ($model->tenant_id !== null && (int) $model->tenant_id !== $current) {
                throw new LogicException('Tentativa de gravar dados em outra loja.');
            }

            $model->tenant_id = $current;
        });

        static::updating(function ($model) {
            if ($model->isDirty('tenant_id')) {
                throw new LogicException('O tenant_id de um registro não pode ser alterado.');
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class, 'tenant_id');
    }
}
