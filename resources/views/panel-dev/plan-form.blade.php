@extends('layouts.panel')
@section('title', $plan->exists ? 'Editar plano' : 'Criar plano')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Planos', 'url' => '/painel-dev/planos'], ['label' => $plan->exists ? 'Editar plano' : 'Criar plano']]" />
@endsection

@section('content')
    <h1 class="mb-4 text-2xl font-bold sm:text-3xl">{{ $plan->exists ? 'Editar plano' : 'Criar plano' }}</h1>

    <form method="post" action="{{ $plan->exists ? '/painel-dev/planos/'.$plan->id : '/painel-dev/planos' }}" class="max-w-xl space-y-4">
        @csrf
        @if ($plan->exists) @method('PATCH') @endif
        <x-ui.field name="name" label="Nome do plano" :value="$plan->name" maxlength="80" autocomplete="off" required />
        <x-ui.field name="description" label="Descrição" :value="$plan->description" maxlength="500" autocomplete="off" />
        <x-ui.field name="price_monthly" label="Valor mensal (R$)" inputmode="decimal" autocomplete="off"
            :value="$plan->exists ? number_format((float) $plan->price_monthly, 2, ',', '') : ''" required />
        <x-ui.field name="billing_cycle_days" label="Ciclo de cobrança (dias)" type="number" min="1" max="366" :value="$plan->billing_cycle_days" required />
        <x-ui.field name="trial_days" label="Dias de teste" type="number" min="0" max="90" :value="$plan->trial_days" required />
        <x-ui.field name="max_products" label="Limite de produtos" type="number" min="1" :value="$plan->max_products" hint="Deixe vazio para não limitar." />
        <label class="flex cursor-pointer items-center gap-3">
            <input type="checkbox" name="is_active" value="1" class="size-5 accent-primary" @checked($errors->any() ? old('is_active') : $plan->is_active)>
            <span>Plano à venda</span>
        </label>
        <button type="submit" class="btn btn-primary">Salvar plano</button>
    </form>
@endsection
