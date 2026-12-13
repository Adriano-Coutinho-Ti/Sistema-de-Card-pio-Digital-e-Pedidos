<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confere os dígitos verificadores. Aceita o formato numérico e o alfanumérico
 * (em uso desde julho de 2026): cada caractere vale o código ASCII menos 48.
 */
class ValidCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::isValid($value)) {
            $fail('Informe um CNPJ válido.');
        }
    }

    public static function normalize(string $value): string
    {
        return strtoupper(str_replace(['.', '/', '-', ' '], '', $value));
    }

    public static function isValid(string $value): bool
    {
        $cnpj = self::normalize($value);

        if (! preg_match('/^[0-9A-Z]{12}\d{2}$/D', $cnpj) || preg_match('/^(.)\1{13}$/D', $cnpj)) {
            return false;
        }

        foreach ([12, 13] as $length) {
            $sum = 0;
            $weight = 2;

            for ($i = $length - 1; $i >= 0; $i--) {
                $sum += (ord($cnpj[$i]) - 48) * $weight;
                $weight = $weight === 9 ? 2 : $weight + 1;
            }

            $digit = $sum % 11 < 2 ? 0 : 11 - ($sum % 11);

            if ((string) $digit !== $cnpj[$length]) {
                return false;
            }
        }

        return true;
    }

    public static function format(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cnpj = self::normalize($value);

        return strlen($cnpj) === 14
            ? substr($cnpj, 0, 2).'.'.substr($cnpj, 2, 3).'.'.substr($cnpj, 5, 3).'/'.substr($cnpj, 8, 4).'-'.substr($cnpj, 12)
            : $value;
    }
}
