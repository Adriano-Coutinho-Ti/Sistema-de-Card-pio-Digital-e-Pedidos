<?php

namespace App\Models\Scopes;

use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class StoreScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $current = app(CurrentStore::class);

        if (! $current->has()) {
            $builder->whereRaw('1 = 0'); // sem loja definida, não devolve nada

            return;
        }

        $builder->where($model->qualifyColumn('tenant_id'), $current->id());
    }
}
