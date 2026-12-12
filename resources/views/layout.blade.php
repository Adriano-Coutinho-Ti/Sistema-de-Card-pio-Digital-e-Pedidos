<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @hasSection('noindex')<meta name="robots" content="noindex">@endif
    <title>@yield('title') — Cardápio Digital</title>
    <style>
        * { box-sizing: border-box; margin: 0; }
        body { min-height: 100vh; display: grid; place-items: center; padding: 24px;
               font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
               background: #0f172a; color: #f8fafc; text-align: center; }
        main { max-width: 480px; }
        .selo { display: inline-block; padding: 6px 16px; border-radius: 999px;
                background: #fb923c; color: #0f172a; font-weight: 700; margin-bottom: 24px; }
        h1 { font-size: clamp(1.8rem, 6vw, 2.6rem); line-height: 1.2; margin-bottom: 16px; }
        p { color: #cbd5e1; line-height: 1.6; }
        a { color: #fb923c; }
    </style>
</head>
<body>
    <main>@yield('content')</main>
</body>
</html>
