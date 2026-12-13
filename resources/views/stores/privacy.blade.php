@extends('layouts.app')
@section('title', 'Privacidade de '.$store->name)

@section('content')
    <div class="mx-auto max-w-2xl space-y-4 py-6">
        <h1 class="text-3xl font-bold break-words">Privacidade em {{ $store->name }}</h1>
        <p class="text-muted">Esta loja é responsável pelos dados usados para atender os seus pedidos. Para consultar, corrigir ou excluir os seus dados, escreva para o e-mail de privacidade abaixo.</p>
        <p class="text-muted">Conteúdo ofensivo ou que viole direitos autorais deve ser informado no canal de denúncias.</p>
        <p class="text-muted">Veja também a <a class="text-link underline" href="/privacidade">Política de Privacidade da plataforma</a>.</p>
        @include('stores.partials.legal')
    </div>
@endsection
