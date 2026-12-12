<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    @hasSection('noindex')<meta name="robots" content="noindex">@endif
    <title>@yield('title') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-clip font-sans antialiased">
    <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>

    <div aria-hidden="true" class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div data-parallax="0.06" class="absolute -top-32 -left-24 size-96 rounded-full bg-accent/10 blur-3xl"></div>
        <div data-parallax="-0.04" class="absolute -right-24 bottom-0 size-96 rounded-full bg-secondary/10 blur-3xl"></div>
    </div>

    <x-ui.navbar :links="$links ?? []" />

    <main id="conteudo" tabindex="-1" class="mx-auto max-w-6xl px-4 py-8">
        @yield('content')
    </main>

    <x-lgpd.footer />
    <x-ui.toast />
    <x-lgpd.cookie-banner />
</body>
</html>
