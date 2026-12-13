@extends('layouts.panel')
@section('title', $store->name)

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Lojas', 'url' => '/painel-dev/lojas'], ['label' => $store->name]]" />
@endsection

@section('content')
    @php
        $suspended = $store->status === \App\Enums\StoreStatus::Suspended;
        $actions = ['store.fee' => 'Taxa alterada', 'store.suspend' => 'Loja suspensa', 'store.reactivate' => 'Loja reativada',
            'store.settings' => 'Dados alterados pela loja', 'team.create' => 'Pessoa cadastrada na equipe', 'team.update' => 'Função alterada',
            'team.access' => 'Acesso ativado ou desativado', 'team.password' => 'Senha temporária gerada'];
    @endphp
    <h1 class="mb-4 text-2xl font-bold break-words sm:text-3xl">{{ $store->name }}</h1>

    <div class="grid gap-4 md:grid-cols-[2fr_1fr]">
        <section class="rounded-xl border border-line bg-panel p-4" aria-labelledby="dados">
            <h2 id="dados" class="mb-2 text-lg font-bold">Dados</h2>
            <dl class="grid gap-x-4 gap-y-2 sm:grid-cols-[auto_1fr]">
                <dt class="text-muted">Endereço</dt><dd class="break-all">/{{ $store->slug }}</dd>
                <dt class="text-muted">Razão social</dt><dd>{{ $store->legal_name ?? 'não informada' }}</dd>
                <dt class="text-muted">CNPJ</dt><dd>{{ $cnpj ?? 'não informado' }}</dd>
                <dt class="text-muted">Status</dt><dd>{{ $store->status->label() }}</dd>
                <dt class="text-muted">Cadastro</dt><dd>{{ $store->created_at->format('d/m/Y H:i') }}</dd>
                @foreach ($owners as $owner)
                    <dt class="text-muted">Dono</dt><dd class="break-all">{{ $owner->user->name }} ({{ $owner->user->email }})</dd>
                @endforeach
            </dl>
        </section>

        <section class="space-y-4 rounded-xl border border-line bg-panel p-4" aria-labelledby="acoes">
            <h2 id="acoes" class="text-lg font-bold">Ações</h2>
            <form method="post" action="/painel-dev/lojas/{{ $store->id }}/taxa" class="space-y-2" id="taxa"
                x-data x-init="if (location.hash === '#taxa') $nextTick(() => $el.querySelector('#marketplace_fee_percent').focus())">
                @csrf
                @method('PATCH')
                <x-ui.field name="marketplace_fee_percent" label="Taxa marketplace (%)" inputmode="decimal" autocomplete="off"
                    :value="number_format((float) $store->marketplace_fee_percent, 2, ',', '')" hint="De 0,00 a 50,00." required />
                <button type="submit" class="btn btn-primary w-full">Salvar taxa</button>
            </form>

            @unless ($store->status === \App\Enums\StoreStatus::Cancelled)
                <form method="post" action="/painel-dev/lojas/{{ $store->id }}/status" x-data
                    x-on:submit="if (! confirm({{ Illuminate\Support\Js::from(($suspended ? 'Reativar ' : 'Suspender ').$store->name.'?') }})) $event.preventDefault()">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="action" value="{{ $suspended ? 'reactivate' : 'suspend' }}">
                    <button type="submit" class="btn w-full {{ $suspended ? 'btn-secondary' : 'btn-danger' }}">{{ $suspended ? 'Reativar loja' : 'Suspender loja' }}</button>
                </form>
            @endunless
        </section>
    </div>

    <section class="mt-4 rounded-xl border border-line bg-panel p-4" aria-labelledby="historico">
        <h2 id="historico" class="mb-2 text-lg font-bold">Histórico de alterações</h2>
        <ul class="divide-y divide-line text-sm">
            @forelse ($history as $entry)
                <li class="py-2">
                    <strong>{{ $actions[$entry->action] ?? $entry->action }}</strong>
                    @if ($entry->action === 'store.fee') de {{ $entry->details['from'] }}% para {{ $entry->details['to'] }}% @endif
                    <span class="block text-muted">{{ $entry->created_at->format('d/m/Y H:i') }} por {{ $entry->user?->name ?? 'conta removida' }}</span>
                </li>
            @empty
                <li class="py-2 text-muted">Nenhuma alteração registrada.</li>
            @endforelse
        </ul>
    </section>
@endsection
