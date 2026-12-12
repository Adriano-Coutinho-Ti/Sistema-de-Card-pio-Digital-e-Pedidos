<?php

namespace App\Tenancy;

use App\Models\Store;

/** Loja da requisição atual. Registrado como "scoped": uma instância por requisição/job. */
class CurrentStore
{
    private ?Store $store = null;

    public function set(Store $store): void
    {
        $this->store = $store;
    }

    public function get(): ?Store
    {
        return $this->store;
    }

    public function id(): ?int
    {
        return $this->store?->id;
    }

    public function has(): bool
    {
        return $this->store !== null;
    }

    public function clear(): void
    {
        $this->store = null;
    }
}
