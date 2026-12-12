@extends('layouts.app')
@section('title', 'Recuperar senha')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Recuperar senha" subtitle="Informe o seu e-mail para receber o link de nova senha.">
        <form method="post" action="/recuperar-senha" class="space-y-4">
            @csrf
            <x-ui.field name="email" label="E-mail" type="email" autocomplete="username" inputmode="email" spellcheck="false" required />
            <x-ui.button type="submit" class="w-full">Enviar link</x-ui.button>
        </form>
        <p class="mt-6 text-sm"><a class="rounded text-link underline underline-offset-4" href="/entrar">Voltar para o login</a></p>
    </x-ui.auth-card>
@endsection
