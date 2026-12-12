@extends('layouts.panel')
@section('title', 'Integrações')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel da plataforma', 'url' => '/painel-dev'], ['label' => 'Integrações']]" />
@endsection

@section('content')
    <h1 class="mb-1 text-2xl font-bold sm:text-3xl">Integrações</h1>
    <p class="mb-4 text-muted">Os valores são criptografados no banco. Chaves salvas não são exibidas novamente.</p>

    <form method="post" action="/painel-dev/integracoes" class="max-w-2xl space-y-4">
        @csrf
        <x-ui.accordion class="bg-panel">
            <details class="group" @if ($errors->isEmpty() || $errors->hasAny(['evolution_url', 'evolution_api_key'])) open @endif>
                <summary class="cursor-pointer rounded-2xl p-4 font-semibold">Evolution API (WhatsApp)</summary>
                <div class="space-y-4 px-4 pb-4">
                    <x-ui.field name="evolution_url" label="URL base" type="url" :value="$values['evolution_url']" autocomplete="off" spellcheck="false" placeholder="https://evolution.exemplo.com" />
                    @include('panel-dev.partials.secret', ['name' => 'evolution_api_key', 'label' => 'Global API Key'])
                    <button type="submit" form="evolution-test" class="btn btn-ghost">Testar conexão salva</button>
                </div>
            </details>
            <details class="group" @if ($errors->hasAny(['mp_public_key', 'mp_access_token', 'mp_client_id', 'mp_client_secret'])) open @endif>
                <summary class="cursor-pointer rounded-2xl p-4 font-semibold">Mercado Pago (Plataforma e OAuth)</summary>
                <div class="space-y-4 px-4 pb-4">
                    <x-ui.field name="mp_public_key" label="Public Key" :value="$values['mp_public_key']" autocomplete="off" spellcheck="false" />
                    @include('panel-dev.partials.secret', ['name' => 'mp_access_token', 'label' => 'Access Token'])
                    <x-ui.field name="mp_client_id" label="Client ID" :value="$values['mp_client_id']" autocomplete="off" spellcheck="false" />
                    @include('panel-dev.partials.secret', ['name' => 'mp_client_secret', 'label' => 'Client Secret'])
                </div>
            </details>
            <details class="group" @if ($errors->has('n8n_webhook_url')) open @endif>
                <summary class="cursor-pointer rounded-2xl p-4 font-semibold">Automações n8n</summary>
                <div class="space-y-4 px-4 pb-4">
                    <x-ui.field name="n8n_webhook_url" label="URL base dos webhooks" type="url" :value="$values['n8n_webhook_url']" autocomplete="off" spellcheck="false" />
                </div>
            </details>
        </x-ui.accordion>
        <button type="submit" class="btn btn-primary">Salvar integrações</button>
    </form>

    <form id="evolution-test" method="post" action="/painel-dev/integracoes/testar">
        @csrf
    </form>
@endsection
