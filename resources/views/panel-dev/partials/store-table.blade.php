@if ($stores->isEmpty())
    <p class="rounded-xl border border-line bg-panel p-4 text-muted">Nenhuma loja encontrada.</p>
@else
    <table class="w-full rounded-xl border border-line bg-panel text-left max-md:block">
        <caption class="sr-only">Lojas cadastradas</caption>
        <thead class="max-md:sr-only">
            <tr class="border-b border-line text-sm text-muted">
                <th scope="col" class="p-3">Loja</th>
                <th scope="col" class="p-3">CNPJ</th>
                <th scope="col" class="p-3">Status</th>
                <th scope="col" class="p-3 text-right">Taxa</th>
                <th scope="col" class="p-3"><span class="sr-only">Ações</span></th>
            </tr>
        </thead>
        <tbody class="max-md:block">
            @foreach ($stores as $store)
                @php
                    $items = [
                        ['label' => 'Alterar taxa marketplace (%)', 'action' => 'fee'],
                        ...match ($store->status) {
                            \App\Enums\StoreStatus::Cancelled => [],
                            \App\Enums\StoreStatus::Suspended => [['label' => 'Reativar loja', 'action' => 'reactivate', 'confirm' => true, 'question' => 'Reativar '.$store->name.'?']],
                            default => [['label' => 'Suspender loja', 'action' => 'suspend', 'danger' => true, 'confirm' => true, 'question' => 'Suspender '.$store->name.'? O cardápio sai do ar até a reativação.']],
                        },
                        ['label' => 'Ver detalhes', 'action' => 'show'],
                    ];
                @endphp
                <tr class="border-b border-line last:border-0 max-md:grid max-md:grid-cols-[1fr_auto] max-md:gap-x-3 max-md:p-3">
                    <td class="min-w-0 p-3 max-md:p-0">
                        <span class="block font-semibold break-words">{{ $store->name }}</span>
                        <span class="block text-sm break-all text-muted">/{{ $store->slug }}</span>
                    </td>
                    <td class="p-3 text-sm tabular-nums max-md:col-start-1 max-md:p-0"><span class="text-muted md:hidden">CNPJ: </span>{{ \App\Rules\ValidCnpj::format($store->cnpj) ?? 'não informado' }}</td>
                    <td class="p-3 text-sm max-md:col-start-1 max-md:p-0">{{ $store->status->label() }}</td>
                    <td class="p-3 text-right tabular-nums max-md:col-start-1 max-md:p-0 max-md:text-left"><span class="text-muted md:hidden">Taxa: </span>{{ number_format((float) $store->marketplace_fee_percent, 2, ',', '.') }}%</td>
                    <td class="p-3 text-right max-md:col-start-2 max-md:row-span-4 max-md:row-start-1 max-md:p-0">
                        <x-ui.kebab-menu :subject="$store->name" :id="$store->id" :items="$items" />
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <nav aria-label="Páginas" class="mt-4 flex items-center justify-between gap-3 text-sm">
        <span class="text-muted">{{ $stores->total() }} {{ $stores->total() === 1 ? 'loja' : 'lojas' }}, página {{ $stores->currentPage() }} de {{ $stores->lastPage() }}</span>
        <span class="flex gap-2">
            @if ($stores->previousPageUrl())
                <a data-page class="btn btn-ghost" href="{{ $stores->previousPageUrl() }}">Anterior</a>
            @endif
            @if ($stores->nextPageUrl())
                <a data-page class="btn btn-ghost" href="{{ $stores->nextPageUrl() }}">Próxima</a>
            @endif
        </span>
    </nav>
@endif
