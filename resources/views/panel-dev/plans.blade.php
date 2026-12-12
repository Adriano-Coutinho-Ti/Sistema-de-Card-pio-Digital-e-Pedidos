@extends('layouts.panel')
@section('title', 'Planos')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Planos']]" />
@endsection

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold sm:text-3xl">Planos</h1>
        <a class="btn btn-primary" href="/painel-dev/planos/novo">Criar plano</a>
    </div>

    <ul class="space-y-3">
        @forelse ($plans as $plan)
            <li class="rounded-xl border border-line bg-panel p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold break-words">{{ $plan->name }} <span class="text-sm font-normal text-muted">({{ $plan->is_active ? 'à venda' : 'inativo' }})</span></h2>
                        @if ($plan->description)
                            <p class="break-words text-muted">{{ $plan->description }}</p>
                        @endif
                    </div>
                    <p class="text-2xl font-bold tabular-nums">R$ {{ number_format((float) $plan->price_monthly, 2, ',', '.') }}<span class="text-sm font-normal text-muted"> por mês</span></p>
                </div>
                <ul class="mt-2 list-disc pl-5 text-sm">
                    <li>Cobrança a cada {{ $plan->billing_cycle_days }} dias</li>
                    <li>{{ $plan->trial_days }} dias de teste</li>
                    <li>{{ $plan->max_products ? 'Até '.$plan->max_products.' produtos' : 'Produtos sem limite' }}</li>
                    <li>Direito de arrependimento de 7 dias, com devolução do valor pago</li>
                    <li>Sem taxas ocultas. Há somente a taxa de marketplace por pedido pago online (padrão 1,00%)</li>
                </ul>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a class="btn btn-ghost" href="/painel-dev/planos/{{ $plan->id }}/editar">Editar</a>
                    <form method="post" action="/painel-dev/planos/{{ $plan->id }}" x-data
                        x-on:submit="if (! confirm({{ Illuminate\Support\Js::from('Excluir o plano '.$plan->name.'? Essa ação não pode ser desfeita.') }})) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-ghost">Excluir</button>
                    </form>
                </div>
            </li>
        @empty
            <li class="rounded-xl border border-line bg-panel p-4 text-muted">Nenhum plano criado.</li>
        @endforelse
    </ul>
@endsection
