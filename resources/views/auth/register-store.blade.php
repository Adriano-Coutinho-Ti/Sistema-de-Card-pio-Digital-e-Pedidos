@extends('layouts.app')
@section('title', 'Cadastrar minha loja')
@section('noindex', '1')

@section('content')
    <x-ui.auth-card title="Cadastrar minha loja" subtitle="Crie o seu acesso e escolha o endereço do cardápio.">
        <form method="post" action="/criar-loja" class="space-y-4" x-data="{ sending: false }" x-on:submit="sending = true" x-on:pageshow.window="sending = false">
            @csrf
            <fieldset class="space-y-4">
                <legend class="mb-2 text-lg font-bold">Responsável</legend>
                <x-ui.field name="name" label="Nome completo" autocomplete="name" maxlength="120" required />
                <x-ui.field name="email" label="E-mail" type="email" autocomplete="email" inputmode="email" spellcheck="false" required />
                <x-ui.field name="phone" label="Telefone ou WhatsApp" type="tel" autocomplete="tel-national" inputmode="tel" hint="Com DDD." required />
                <x-ui.field name="birth_date" label="Data de nascimento" type="date" autocomplete="bday" required />
                <x-ui.field name="password" label="Senha" type="password" autocomplete="new-password" minlength="8"
                    hint="No mínimo 8 caracteres, com letra maiúscula, minúscula e número." required />
            </fieldset>

            <fieldset class="space-y-4" x-data="slugPreview({{ Illuminate\Support\Js::from(old('slug', '')) }})">
                <legend class="mb-2 text-lg font-bold">Loja</legend>
                <x-ui.field name="store_name" label="Nome da loja" autocomplete="organization" maxlength="120"
                    x-on:input="follow($event.target.value)" required />
                <div>
                    <x-ui.field name="slug" label="Endereço desejado" autocomplete="off" spellcheck="false" maxlength="60"
                        x-model="slug" x-on:input="edited = true" x-on:blur="slug = normalize(slug)" required />
                    <p class="mt-1 text-sm break-all text-muted" aria-live="polite">
                        Seu cardápio ficará em <strong class="text-text">{{ request()->getHttpHost() }}/<span x-text="normalize(slug) || 'sua-loja'">sua-loja</span></strong>
                    </p>
                </div>
            </fieldset>

            <div class="space-y-3">
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="terms" value="1" class="mt-1 size-5 shrink-0 accent-primary" @checked(old('terms')) required>
                    <span>Li e aceito os <a class="text-link underline" href="/termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a class="text-link underline" href="/privacidade" target="_blank" rel="noopener">Política de Privacidade</a>.</span>
                </label>
                @error('terms')
                    <p class="border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>
                @enderror
                <label class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" name="marketing_opt_in" value="1" class="mt-1 size-5 shrink-0 accent-primary" @checked(old('marketing_opt_in'))>
                    <span>Quero receber novidades e comunicações de marketing (opcional).</span>
                </label>
            </div>

            <x-ui.button type="submit" class="w-full" x-bind:disabled="sending">
                <span x-text="sending ? 'Criando…' : 'Criar minha loja'">Criar minha loja</span>
            </x-ui.button>
        </form>
        <p class="mt-6 text-sm">Já tem acesso? <a class="rounded text-link underline underline-offset-4" href="/entrar">Entrar</a></p>
    </x-ui.auth-card>
@endsection
