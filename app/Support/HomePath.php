<?php

namespace App\Support;

use App\Enums\StoreStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;

final class HomePath
{
    /** Destino conforme o perfil; para quem tem loja, guarda na sessão a loja em uso. */
    public static function for(Request $request, User $user): string
    {
        if ($user->is_platform_dev) {
            return '/painel-dev';
        }

        $link = $user->storeLinks()->where('is_active', true)
            ->whereHas('store', fn ($store) => $store->where('status', '!=', StoreStatus::Cancelled))
            ->orderByRaw("FIELD(role, 'owner', 'staff', 'courier')")->first();

        if ($link === null) {
            return '/';
        }

        $request->session()->put('store_id', $link->store_id);

        return $link->role === UserRole::Courier ? '/entregador' : '/painel';
    }
}
