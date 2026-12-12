<?php

namespace App\Http\Middleware;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\Store;
use App\Models\StoreUser;
use App\Support\SecurityLog;
use App\Tenancy\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso: store.role:owner ou store.role:owner,staff (sempre depois de "auth").
 * A loja vem da sessão e o papel é lido do banco a cada requisição; nada do navegador é considerado.
 */
class EnsureStoreRole
{
    public function __construct(private CurrentStore $current) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $this->current->clear();

        $store = Store::find($request->session()->get('store_id'));
        $link = $store === null || $request->user() === null ? null : StoreUser::where('store_id', $store->id)
            ->where('user_id', $request->user()->id)->where('is_active', true)->first();

        $blocked = $link === null
            || ! in_array($link->role->value, $roles, true)
            || $store->status === StoreStatus::Cancelled
            || ($store->status === StoreStatus::Suspended && $link->role !== UserRole::Owner);

        if ($blocked) {
            SecurityLog::warning('Acesso negado à área da loja', $request, [
                'store_id' => $store?->id, 'role' => $link?->role->value,
            ]);
            abort(403);
        }

        $this->current->set($store);
        $request->attributes->set('store_link', $link);

        try {
            return $next($request);
        } finally {
            $this->current->clear();
        }
    }
}
