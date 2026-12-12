@extends('layouts.app')
@section('title', 'Nova senha')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Criar nova senha">
        <form method="post" action="/recuperar-senha/redefinir" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-ui.field name="email" label="E-mail" type="email" autocomplete="username" :value="$email" required />
            <x-ui.field name="password" label="Nova senha" type="password" autocomplete="new-password" minlength="8"
                hint="No mínimo 8 caracteres, com letra maiúscula, minúscula e número." required />
            <x-ui.button type="submit" class="w-full">Salvar nova senha</x-ui.button>
        </form>
    </x-ui.auth-card>
@endsection
