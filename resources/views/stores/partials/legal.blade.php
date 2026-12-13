{{-- Dados informados pelo lojista, exibidos automaticamente na vitrine. --}}
<section class="mt-10 border-t border-line pt-4 text-sm text-muted" aria-label="Dados legais da loja">
    @if ($store->legal_name)
        <p class="font-semibold text-text break-words">{{ $store->legal_name }}</p>
        <p>CNPJ {{ \App\Rules\ValidCnpj::format($store->cnpj) }}</p>
        @if ($store->fullAddress())<p class="break-words">{{ $store->fullAddress() }}</p>@endif
        <p>Privacidade: <a class="break-all underline" href="mailto:{{ $store->privacy_email }}">{{ $store->privacy_email }}</a></p>
        <p>Denúncias e direitos autorais: <a class="break-all underline" href="mailto:{{ $store->abuse_email }}">{{ $store->abuse_email }}</a></p>
        @if ($store->support_phone)<p>Suporte: <a class="underline" href="tel:+55{{ $store->support_phone }}">{{ $store->support_phone }}</a></p>@endif
    @else
        <p>Esta loja ainda não informou os dados legais.</p>
    @endif
    <p class="mt-2"><a class="underline" href="/{{ $store->slug }}/privacidade">Privacidade desta loja</a></p>
</section>
