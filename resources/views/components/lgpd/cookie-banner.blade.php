@php
    $prefs = app(\App\Services\LgpdConsentService::class)->preferences(request());
    $open = $prefs === null || request()->is('preferencias-cookies');
    $state = ['decided' => $prefs !== null, 'open' => $open,
        'analytics' => $prefs['analytics'] ?? false, 'marketing' => $prefs['marketing'] ?? false];
    $categories = [
        'analytics' => ['Analíticos', 'Medem o uso das páginas para melhorar o sistema.'],
        'marketing' => ['Marketing', 'Permitem medir anúncios e mostrar ofertas em outros sites.'],
    ];
@endphp

{{-- Conteúdo de <template> é inerte: nada é baixado até o JavaScript ativar a categoria aceita. --}}
@foreach (array_keys($categories) as $category)
    @foreach (config("lgpd.scripts.$category", []) as $src)
        <template data-consent="{{ $category }}"><script src="{{ $src }}" async></script></template>
    @endforeach
@endforeach

<section data-ui="cookie-banner" aria-labelledby="cookie-title" class="fixed inset-x-0 bottom-0 z-40 p-3"
    x-data="cookieBanner({{ Illuminate\Support\Js::from($state) }})" x-show="open"
    x-on:cookies-open.window="reopen()" @unless ($open) style="display: none" @endunless>
    <div class="glass bg-panel/95 mx-auto max-h-[75vh] max-w-3xl overflow-y-auto overscroll-contain rounded-2xl p-4">
        <h2 id="cookie-title" tabindex="-1" class="text-base font-bold">Cookies e privacidade</h2>
        <p class="mt-1 text-sm text-muted">Usamos cookies necessários para o sistema funcionar. Os opcionais só são ligados se você permitir. <a class="text-link underline" href="/privacidade">Política de Privacidade</a></p>

        <form method="post" action="/preferencias-cookies" class="mt-3" x-on:submit.prevent="save($event)">
            @csrf
            <details class="mb-3" x-ref="details">
                <summary class="cursor-pointer rounded text-sm font-semibold underline underline-offset-4">Configurar preferências</summary>
                <ul class="mt-3 space-y-3 text-sm">
                    <li>
                        <p class="font-semibold">Necessários (sempre ativos)</p>
                        <p class="text-muted">Login, segurança e a sua própria escolha de cookies.</p>
                    </li>
                    @foreach ($categories as $category => [$label, $description])
                        <li>
                            <label class="flex cursor-pointer items-start gap-3">
                                <input type="checkbox" name="{{ $category }}" value="1" x-model="{{ $category }}"
                                    class="mt-0.5 size-5 shrink-0 accent-primary" @checked($state[$category])>
                                <span><strong>{{ $label }}</strong><br><span class="text-muted">{{ $description }}</span></span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </details>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:justify-end">
                <button type="submit" name="choice" value="reject" class="btn btn-primary text-sm">Recusar opcionais</button>
                <button type="submit" name="choice" value="selected" class="btn btn-ghost text-sm">Aceitar selecionados</button>
                <button type="submit" name="choice" value="all" class="btn btn-primary col-span-2 text-sm">Aceitar todos</button>
            </div>
        </form>
    </div>
</section>
