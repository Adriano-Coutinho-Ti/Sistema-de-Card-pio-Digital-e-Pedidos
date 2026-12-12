@extends('layouts.app')
@section('title', 'Descadastro')
@section('noindex', '1')

@section('content')
    <div class="mx-auto max-w-xl py-10">
        @if ($found)
            <h1 class="mb-4 text-3xl font-bold">Descadastro confirmado</h1>
            <p class="text-muted">Você não receberá mais ofertas e novidades por e-mail. Avisos sobre a sua conta, como a recuperação de senha, continuam sendo enviados.</p>
        @else
            <h1 class="mb-4 text-3xl font-bold">Conta não encontrada</h1>
            <p class="text-muted">Este link não corresponde a uma conta ativa. Você não receberá ofertas por ele.</p>
        @endif
    </div>
@endsection
