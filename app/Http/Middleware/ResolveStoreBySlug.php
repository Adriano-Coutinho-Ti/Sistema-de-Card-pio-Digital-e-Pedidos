<?php

namespace App\Http\Middleware;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Support\StoreSlug;
use App\Tenancy\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStoreBySlug
{
    public function __construct(private CurrentStore $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->current->clear();

        $slug = strtolower((string) $request->route('slug'));
        abort_unless(StoreSlug::isValid($slug), 404);

        $store = Store::where('slug', $slug)->first();
        abort_if($store === null || $store->status === StoreStatus::Cancelled, 404);

        if ($store->status === StoreStatus::Suspended) {
            return redirect()->route('store.unavailable');
        }

        $this->current->set($store);

        try {
            return $next($request);
        } finally {
            $this->current->clear();
        }
    }
}
