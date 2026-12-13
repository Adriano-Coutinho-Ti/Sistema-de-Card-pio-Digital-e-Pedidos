@extends('layouts.app')
@section('title', 'Primeiro acesso')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Crie a sua senha" subtitle="A senha temporária só serve para este passo.">
        <form method="post" action="/primeiro-acesso" class="space-y-4">
            @csrf
            <div class="space-y-4" x-data="ageGate({{ Illuminate\Support\Js::from(old('birth_date', '')) }})">
                @if ($needsConsent)
                    <x-ui.field name="birth_date" label="Data de nascimento" type="date" autocomplete="bday" min="1900-01-02"
                        max="{{ today()->toDateString() }}" x-on:input="birth = $event.target.value" required />
                    <x-lgpd.age-parental-fields />
                @endif
                <x-ui.field name="password" label="Nova senha" type="password" autocomplete="new-password" minlength="8"
                    hint="No mínimo 8 caracteres, com letra maiúscula, minúscula e número." required />
            </div>
            @if ($needsConsent)
                <x-lgpd.signup-consents />
            @endif
            <x-ui.button type="submit" class="w-full">Salvar e entrar</x-ui.button>
        </form>
    </x-ui.auth-card>
@endsection
