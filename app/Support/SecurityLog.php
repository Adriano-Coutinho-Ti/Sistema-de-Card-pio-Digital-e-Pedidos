<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Registro de acessos negados e tentativas suspeitas (storage/logs/security-*.log). */
final class SecurityLog
{
    public static function warning(string $event, Request $request, array $extra = []): void
    {
        Log::channel('security')->warning($event, LogSanitizer::data([
            'user_id' => $request->user()?->id,
            'ip' => $request->ip(),
            'method' => $request->method(),
            // O padrão da rota, e não a URL, para não gravar tokens do endereço.
            'path' => $request->route()?->uri() ?? $request->path(),
            ...$extra,
        ]));
    }

    public static function maskEmail(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 2).'***@'.$domain;
    }
}
