<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;color:#0f172a;font-family:Arial,Helvetica,sans-serif;line-height:1.5">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;padding:24px">
        <p style="margin:0 0 16px;font-weight:bold">{{ config('app.name') }}</p>
        @yield('content')
    </div>
    <p style="max-width:560px;margin:16px auto 0;font-size:12px;color:#475569">
        Para não receber ofertas e novidades por e-mail, <a href="{{ $unsubscribeUrl }}" style="color:#9a3412">descadastre-se com um clique</a>.
    </p>
</body>
</html>
