@props(['links' => [], 'brand' => config('app.name'), 'home' => '/'])
<header data-ui="navbar" class="sticky top-0 z-40 border-b border-line bg-bg/95"
    x-data="{ open: false }"
    x-trap.noscroll="open"
    x-on:keydown.escape.window="open = false"
    x-on:resize.window="if (window.innerWidth >= 1024) open = false">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3">
        <a href="{{ $home }}" class="rounded font-bold">{{ $brand }}</a>

        <div class="flex items-center gap-2">
        @if ($links)
            <nav aria-label="Principal" class="hidden lg:block">
                <ul class="flex gap-1">
                    @foreach ($links as $link)
                        <li><a href="{{ $link['url'] }}" class="block rounded-lg px-3 py-2 text-muted hover:bg-glass hover:text-text">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>

            <button type="button" class="btn btn-ghost px-3 lg:hidden" aria-controls="menu-mobile" aria-expanded="false"
                x-bind:aria-expanded="open.toString()" x-on:click="open = ! open">
                <span class="sr-only" x-text="open ? 'Fechar menu' : 'Abrir menu'">Abrir menu</span>
                <svg aria-hidden="true" class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path x-show="! open" d="M4 7h16M4 12h16M4 17h16" />
                    <path x-show="open" x-cloak d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        @endif

        @auth
            <form method="post" action="/sair">
                @csrf
                <button type="submit" class="btn btn-ghost">Sair</button>
            </form>
        @endauth
        </div>
    </div>

    @if ($links)
        <nav id="menu-mobile" aria-label="Menu" class="border-t border-line bg-panel lg:hidden" x-show="open" x-cloak>
            <ul class="mx-auto max-w-6xl px-4 py-2">
                @foreach ($links as $link)
                    <li><a href="{{ $link['url'] }}" x-on:click="open = false" class="block rounded-lg px-3 py-3">{{ $link['label'] }}</a></li>
                @endforeach
            </ul>
        </nav>

        <noscript>
            <nav aria-label="Menu sem JavaScript" class="flex flex-wrap gap-3 px-4 pb-3 lg:hidden">
                @foreach ($links as $link)
                    <a href="{{ $link['url'] }}" class="underline">{{ $link['label'] }}</a>
                @endforeach
            </nav>
        </noscript>
    @endif
</header>
