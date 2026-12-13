@extends('layouts.panel')
@section('title', 'Configurações da Loja')
@section('task', 'T006')

@section('breadcrumb')
    <x-ui.breadcrumb :items="[['label' => 'Painel', 'url' => '/painel'], ['label' => 'Configurações da Loja']]" />
@endsection

@section('content')
    @php
        $base = '/painel/'.$store->slug.'/configuracoes';
        $legalFields = ['legal_name', 'cnpj', 'zip_code', 'street', 'street_number', 'address_complement', 'district', 'city', 'state', 'privacy_email', 'abuse_email', 'support_phone'];
        $identityErrors = $errors->hasAny(['name', 'slogan', 'primary_color', 'logo', 'banner']);
        $hourErrors = $errors->has('days') || $errors->has('days.*');
        $legalOpen = $errors->hasAny($legalFields) || (! $identityErrors && ! $hourErrors);
        $zip = $store->zip_code ? substr($store->zip_code, 0, 5).'-'.substr($store->zip_code, 5) : null;
        $openNow = $store->isOpenNow();
    @endphp

    <h1 class="mb-1 text-2xl font-bold sm:text-3xl">Deixe sua loja pronta para vender 24h com transparência jurídica em menos de 5 minutos</h1>
    <p class="mb-6 text-muted">Os dados legais aparecem no rodapé e na página de privacidade do seu cardápio: <a class="break-all text-link underline" href="/{{ $store->slug }}">/{{ $store->slug }}</a></p>

    <div class="space-y-4">
        <x-ui.glass-card>
            <details @if ($identityErrors) open @endif>
                <summary class="cursor-pointer rounded text-lg font-bold">Identidade visual da loja</summary>
                <form method="post" action="{{ $base }}/identidade" enctype="multipart/form-data" class="mt-4 grid gap-4 md:grid-cols-2">
                    @csrf
                    @method('PATCH')
                    <x-ui.field name="name" label="Nome fantasia" :value="$store->name" maxlength="120" autocomplete="organization" required />
                    <x-ui.field name="slogan" label="Slogan" :value="$store->slogan" maxlength="160" autocomplete="off" />
                    <x-ui.field name="logo" label="Logo" type="file" accept="image/png,image/jpeg,image/webp" hint="JPG, PNG ou WebP, até 2 MB." />
                    <x-ui.field name="banner" label="Banner" type="file" accept="image/png,image/jpeg,image/webp" hint="Imagem larga, até 2 MB." />
                    <x-ui.field name="primary_color" label="Cor principal" :value="$store->primary_color" maxlength="7" autocomplete="off" spellcheck="false"
                        placeholder="#c2410c" hint="Código #rrggbb. Vazio usa a cor padrão. Tons de roxo não são aceitos." />
                    <div class="flex items-end gap-3">
                        @if ($store->logo_path)
                            <img src="{{ asset('storage/'.$store->logo_path) }}" alt="Logo atual de {{ $store->name }}" width="64" height="64" class="size-16 rounded-xl border border-line object-cover">
                        @endif
                        <x-ui.button type="submit">Salvar identidade</x-ui.button>
                    </div>
                </form>
            </details>
        </x-ui.glass-card>

        <x-ui.glass-card>
            <details @if ($legalOpen) open @endif>
                <summary class="cursor-pointer rounded text-lg font-bold">Dados legais e conformidade LGPD</summary>
                <form method="post" action="{{ $base }}/legal" class="mt-4 grid gap-4 md:grid-cols-6">
                    @csrf
                    @method('PATCH')
                    <div class="md:col-span-4"><x-ui.field name="legal_name" label="Razão social" :value="$store->legal_name" maxlength="150" autocomplete="off" required /></div>
                    <div class="md:col-span-2"><x-ui.field name="cnpj" label="CNPJ" :value="\App\Rules\ValidCnpj::format($store->cnpj)" maxlength="18" autocomplete="off" spellcheck="false" placeholder="00.000.000/0000-00" required /></div>
                    <div class="md:col-span-2"><x-ui.field name="zip_code" label="CEP" :value="$zip" maxlength="9" inputmode="numeric" autocomplete="postal-code" required /></div>
                    <div class="md:col-span-4"><x-ui.field name="street" label="Rua" :value="$store->street" maxlength="150" autocomplete="address-line1" required /></div>
                    <div class="md:col-span-2"><x-ui.field name="street_number" label="Número" :value="$store->street_number" maxlength="20" autocomplete="off" required /></div>
                    <div class="md:col-span-4"><x-ui.field name="address_complement" label="Complemento" :value="$store->address_complement" maxlength="80" autocomplete="address-line2" /></div>
                    <div class="md:col-span-2"><x-ui.field name="district" label="Bairro" :value="$store->district" maxlength="80" autocomplete="address-level3" required /></div>
                    <div class="md:col-span-3"><x-ui.field name="city" label="Cidade" :value="$store->city" maxlength="80" autocomplete="address-level2" required /></div>
                    <div class="md:col-span-1">
                        <label for="state" class="mb-1 block text-sm font-semibold">UF</label>
                        <select id="state" name="state" class="field" autocomplete="address-level1" required @error('state') aria-invalid="true" aria-describedby="state-error" @enderror>
                            <option value="">--</option>
                            @foreach ($states as $uf)
                                <option value="{{ $uf }}" @selected(old('state', $store->state) === $uf)>{{ $uf }}</option>
                            @endforeach
                        </select>
                        @error('state')<p id="state-error" class="mt-1 border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>@enderror
                    </div>
                    <div class="md:col-span-3"><x-ui.field name="privacy_email" label="E-mail de privacidade (DPO)" type="email" :value="$store->privacy_email" autocomplete="off" spellcheck="false" required /></div>
                    <div class="md:col-span-3"><x-ui.field name="abuse_email" label="E-mail de denúncias e direitos autorais" type="email" :value="$store->abuse_email" autocomplete="off" spellcheck="false" required /></div>
                    <div class="md:col-span-3"><x-ui.field name="support_phone" label="Telefone de suporte" type="tel" :value="$store->support_phone" maxlength="20" autocomplete="off" /></div>
                    <div class="md:col-span-6"><x-ui.button type="submit">Salvar dados legais</x-ui.button></div>
                </form>
            </details>
        </x-ui.glass-card>

        <x-ui.glass-card>
            <details @if ($hourErrors) open @endif>
                <summary class="cursor-pointer rounded text-lg font-bold">Horários de funcionamento</summary>

                <div class="mt-4 rounded-xl border border-line bg-panel p-4">
                    <p class="font-semibold">Agora a loja está {{ $openNow ? 'aberta' : 'fechada' }}
                        <span class="font-normal text-muted">({{ match ($store->manual_status) { 'open' => 'aberta manualmente', 'paused' => 'recebimento pausado', default => 'seguindo os horários' } }})</span></p>
                    <form method="post" action="{{ $base }}/recebimento" class="mt-3 flex flex-wrap gap-2">
                        @csrf
                        @method('PATCH')
                        <button type="submit" name="mode" value="open" class="btn btn-secondary">Loja Aberta Agora</button>
                        <button type="submit" name="mode" value="paused" class="btn btn-danger">Pausar Recebimento</button>
                        <button type="submit" name="mode" value="auto" class="btn btn-ghost">Seguir os horários</button>
                    </form>
                </div>

                <form method="post" action="{{ $base }}/horarios" class="mt-4 space-y-3">
                    @csrf
                    @method('PATCH')
                    <p class="text-sm text-muted">Um fechamento menor que a abertura (ex.: 18:00 às 02:00) vale até a madrugada seguinte. O segundo turno é opcional.</p>
                    @error('days')<p class="border-l-4 border-danger pl-2 text-sm font-semibold">{{ $message }}</p>@enderror
                    @foreach (['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'] as $day => $label)
                        @php $saved = $hours->get($day); @endphp
                        <fieldset class="rounded-xl border border-line p-3">
                            <legend class="px-1 font-bold">{{ $label }}</legend>
                            <label class="mb-2 flex cursor-pointer items-center gap-2">
                                <input type="hidden" name="days[{{ $day }}][is_open]" value="0">
                                <input type="checkbox" name="days[{{ $day }}][is_open]" value="1" class="size-5 accent-primary" @checked(old("days.$day.is_open", $saved?->is_open))>
                                <span>Abre neste dia</span>
                            </label>
                            <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
                                @foreach (['open_time' => 'Abre', 'close_time' => 'Fecha', 'second_open_time' => 'Abre (2º turno)', 'second_close_time' => 'Fecha (2º turno)'] as $key => $text)
                                    <label class="block text-sm">
                                        <span class="mb-1 block">{{ $text }}</span>
                                        <input type="time" name="days[{{ $day }}][{{ $key }}]" class="field"
                                            value="{{ old("days.$day.$key", $saved?->{$key} ? substr($saved->{$key}, 0, 5) : '') }}">
                                    </label>
                                @endforeach
                            </div>
                            @foreach ($errors->get("days.$day.*") as $messages)
                                <p class="mt-2 border-l-4 border-danger pl-2 text-sm font-semibold">{{ $messages[0] }}</p>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <x-ui.button type="submit">Salvar horários</x-ui.button>
                </form>
            </details>
        </x-ui.glass-card>
    </div>
@endsection
