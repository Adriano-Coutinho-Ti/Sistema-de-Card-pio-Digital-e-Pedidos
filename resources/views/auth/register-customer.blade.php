@extends('layouts.app')
@section('title', 'Criar conta')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Criar conta" subtitle="Para fazer pedidos nas lojas.">
        <form method="post" action="/criar-conta" class="space-y-4"
            x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
            @csrf
            <div class="space-y-4" x-data="ageGate({{ Illuminate\Support\Js::from(old('birth_date', '')) }})">
                <x-ui.field name="name" label="Nome completo" autocomplete="name" maxlength="120" required />
                <x-ui.field name="email" label="E-mail" type="email" autocomplete="email" inputmode="email" spellcheck="false" required />
                <x-ui.field name="birth_date" label="Data de nascimento" type="date" autocomplete="bday" min="1900-01-02"
                    max="{{ today()->toDateString() }}" x-on:input="birth = $event.target.value" required />
                <x-lgpd.age-parental-fields />
                <x-ui.field name="password" label="Senha" type="password" autocomplete="new-password" minlength="8"
                    hint="No mínimo 8 caracteres, com letra maiúscula, minúscula e número." required />
            </div>

            <x-lgpd.signup-consents />

            <x-ui.button type="submit" class="w-full" x-bind:disabled="sending">
                <span x-text="sending ? 'Criando…' : 'Criar minha conta'">Criar minha conta</span>
            </x-ui.button>
        </form>
        <p class="mt-6 text-sm">Já tem acesso? <a class="rounded text-link underline underline-offset-4" href="/entrar">Entrar</a></p>
    </x-ui.auth-card>
@endsection
