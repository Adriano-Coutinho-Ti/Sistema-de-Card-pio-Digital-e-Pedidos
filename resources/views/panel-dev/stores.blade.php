@extends('layouts.panel')
@section('title', 'Lojas')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Lojas']]" />
@endsection

@section('content')
    <h1 class="mb-4 text-2xl font-bold sm:text-3xl">Lojas</h1>

    <div x-data="storeList({{ $stores === null ? 'true' : 'false' }})" x-on:kebab-action="act($event.detail)">
        <form method="get" action="/painel-dev/lojas" class="mb-4 flex flex-wrap items-end gap-3" x-ref="filters" x-on:submit.prevent="filter()">
            <div class="min-w-0 flex-1 basis-64">
                <label for="q" class="mb-1 block text-sm font-semibold">Buscar por nome, endereço ou CNPJ</label>
                <input id="q" name="q" type="search" value="{{ $search }}" autocomplete="off" spellcheck="false" maxlength="100" class="field">
            </div>
            <x-ui.dropdown name="status" label="Status" class="w-48" :selected="$status?->value ?? ''"
                :options="['' => 'Todos', 'active' => 'Ativa', 'overdue' => 'Inadimplente', 'suspended' => 'Suspensa', 'trial' => 'Em teste', 'cancelled' => 'Cancelada']" />
            <button type="submit" class="btn btn-primary">Filtrar</button>
        </form>

        <div x-show="loading" @unless ($stores === null) style="display: none" @endunless>
            <x-ui.skeleton variant="table" :rows="5" />
        </div>

        <div x-ref="results" x-show="! loading" aria-live="polite" x-on:click="paginate($event)">
            @if ($stores !== null)
                @include('panel-dev.partials.store-table')
            @endif
        </div>

        <noscript>
            <p class="mt-3"><a class="text-link underline" href="{{ request()->fullUrlWithQuery(['sem_js' => 1]) }}">Mostrar a lista sem JavaScript</a></p>
        </noscript>

        <form method="post" x-ref="statusForm" hidden>
            @csrf
            @method('PATCH')
            <input type="hidden" name="action">
        </form>
    </div>
@endsection
