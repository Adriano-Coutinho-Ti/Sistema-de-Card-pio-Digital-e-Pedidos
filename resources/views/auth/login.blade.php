@extends('layouts.app')
@section('title', 'Entrar')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Entrar" subtitle="Acesse o painel da sua loja ou as suas entregas.">
        <form method="post" action="/entrar" class="space-y-4" x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
            @csrf
            <x-ui.field name="email" label="E-mail" type="email" autocomplete="username" inputmode="email" spellcheck="false" required />
            <x-ui.field name="password" label="Senha" type="password" autocomplete="current-password" required />
            <x-ui.button type="submit" class="w-full" x-bind:disabled="sending">
                <span x-text="sending ? 'Entrando…' : 'Entrar no sistema'">Entrar no sistema</span>
            </x-ui.button>
        </form>
        <p class="mt-6 flex flex-wrap justify-between gap-3 text-sm">
            <a class="rounded text-link underline underline-offset-4" href="/recuperar-senha">Esqueci minha senha</a>
            <a class="rounded text-link underline underline-offset-4" href="/criar-loja">Cadastrar minha loja</a>
            <a class="rounded text-link underline underline-offset-4" href="/criar-conta">Criar conta de cliente</a>
        </p>
    </x-ui.auth-card>
@endsection
