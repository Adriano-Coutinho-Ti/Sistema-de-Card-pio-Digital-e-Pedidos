<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Remove senhas, tokens e documentos de tudo que vai para o log. */
final class LogSanitizer
{
    private const REMOVED = '[REMOVIDO]';

    private const SENSITIVE_KEYS = '/pass|senha|token|secret|segredo|authorization|cookie|api[_-]?key|client_key|card|cartao|cvv|cvc|cpf|cnpj|signature|pix|birth|parental/i';

    public static function data(mixed $value, int $depth = 0): mixed
    {
        if ($value instanceof UploadedFile) {
            return '[arquivo '.$value->getSize().' bytes]';
        }

        if (is_array($value)) {
            if ($depth >= 5) {
                return '[profundidade máxima]';
            }

            $clean = [];
            foreach (array_slice($value, 0, 100, true) as $key => $item) {
                $clean[$key] = preg_match(self::SENSITIVE_KEYS, (string) $key)
                    ? self::REMOVED
                    : self::data($item, $depth + 1);
            }

            return $clean;
        }

        return is_string($value) ? mb_substr(self::text($value), 0, 500) : $value;
    }

    public static function text(string $text): string
    {
        return preg_replace([
            '/\bBearer\s+[A-Za-z0-9._\-]+/i',
            '/\b(?:APP_USR|TEST|TG)-[A-Za-z0-9\-]+/',
            '/\beyJ[A-Za-z0-9+\/=_\-]{20,}/', // valores criptografados e JWT
            '/((?:password|senha|token|secret|api[_-]?key)["\']?\s*[=:]\s*["\']?)[^\s"\'&,;]+/i',
        ], [self::REMOVED, self::REMOVED, self::REMOVED, '$1'.self::REMOVED], $text) ?? self::REMOVED;
    }

    /** Para SQL e mensagens do banco: apaga também qualquer valor entre aspas. */
    public static function sql(string $text): string
    {
        // Apóstrofo de palavra (doesn't, O'Brien) não pode desalinhar a contagem das aspas.
        $text = preg_replace('/(?<=\p{L})\'(?=\p{L})/u', '’', self::text($text)) ?? self::REMOVED;

        return preg_replace(
            ["/'(?:[^'\\\\]|\\\\.)*'/", '/"(?:[^"\\\\]|\\\\.)*"/'],
            ["'?'", '"?"'],
            $text
        ) ?? self::REMOVED;
    }
}
