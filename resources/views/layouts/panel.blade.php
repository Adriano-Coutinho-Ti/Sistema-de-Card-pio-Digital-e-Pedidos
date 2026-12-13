<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f8fafc">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-clip font-sans antialiased" @hasSection('task') data-task="@yield('task')" @endif>
    <a href="#conteudo" class="skip-link">Pular para o conteúdo</a>

    <x-ui.navbar :links="$links ?? []" />

    <main id="conteudo" tabindex="-1" class="mx-auto max-w-6xl px-4 py-6">
        @hasSection('breadcrumb')
            <div class="mb-4">@yield('breadcrumb')</div>
        @endif
        @yield('content')
    </main>

    <x-lgpd.footer />
    <x-ui.toast />
    <x-lgpd.cookie-banner />
</body>
</html>
