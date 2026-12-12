@extends('layouts.panel')
@section('title', 'Visão geral')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Visão geral']]" />
@endsection

@section('content')
    <h1 class="mb-4 text-2xl font-bold sm:text-3xl">Visão geral</h1>

    <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Lojas ativas', $active, $trial.' em teste'],
            ['Lojas inadimplentes', $overdue, 'Marcadas pela cobrança'],
            ['Receita de assinaturas', 'R$ 0,00', 'Sem cobranças ainda'],
            ['Volume transacionado', 'R$ 0,00', 'Sem pedidos pagos ainda'],
        ] as [$label, $value, $note])
            <div class="rounded-xl border border-line bg-panel p-4">
                <dt class="text-sm text-muted">{{ $label }}</dt>
                <dd class="mt-1 text-2xl font-bold tabular-nums">{{ $value }}</dd>
                <dd class="text-xs text-muted">{{ $note }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-4 md:grid-cols-[2fr_1fr]">
        <section class="rounded-xl border border-line bg-panel p-4" aria-labelledby="recentes">
            <h2 id="recentes" class="mb-2 text-lg font-bold">Cadastros recentes</h2>
            <ul class="divide-y divide-line">
                @forelse ($recent as $store)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <a class="min-w-0 truncate rounded text-link underline underline-offset-4" href="/painel-dev/lojas/{{ $store->id }}">{{ $store->name }}</a>
                        <span class="shrink-0 text-sm text-muted">{{ $store->status->label() }}</span>
                    </li>
                @empty
                    <li class="py-2 text-muted">Nenhuma loja cadastrada.</li>
                @endforelse
            </ul>
        </section>
        <section class="rounded-xl border border-line bg-panel p-4" aria-labelledby="atalhos">
            <h2 id="atalhos" class="mb-2 text-lg font-bold">Atalhos</h2>
            <ul class="space-y-2">
                <li><a class="btn btn-ghost w-full" href="/painel-dev/planos/novo">Criar plano</a></li>
                <li><a class="btn btn-ghost w-full" href="/painel-dev/integracoes">Configurar integrações</a></li>
            </ul>
        </section>
    </div>
@endsection
