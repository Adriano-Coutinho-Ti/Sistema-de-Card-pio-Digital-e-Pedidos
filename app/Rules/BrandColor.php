<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Cor da loja: #rrggbb, sem tons de roxo (regra visual do sistema). */
class BrandColor implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^#[0-9a-f]{6}$/iD', $value)) {
            $fail('Informe a cor no formato #rrggbb.');

            return;
        }

        [$hue, $saturation] = self::hueAndSaturation($value);

        if ($saturation >= 0.2 && $hue >= 235 && $hue <= 330) {
            $fail('Tons de roxo não são permitidos. Escolha outra cor.');
        }
    }

    /** Cor do texto que fica legível sobre o fundo informado. */
    public static function textOn(string $color): string
    {
        [$r, $g, $b] = array_map(function (string $hex) {
            $channel = hexdec($hex) / 255;

            return $channel <= 0.04045 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($color, 1), 2));

        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return 1.05 / ($luminance + 0.05) >= ($luminance + 0.05) / 0.05 ? '#ffffff' : '#000000';
    }

    private static function hueAndSaturation(string $color): array
    {
        [$r, $g, $b] = array_map(fn (string $hex) => hexdec($hex) / 255, str_split(substr($color, 1), 2));
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        if ($delta == 0) {
            return [0, 0];
        }

        $hue = match ($max) {
            $r => fmod(($g - $b) / $delta, 6),
            $g => ($b - $r) / $delta + 2,
            default => ($r - $g) / $delta + 4,
        } * 60;

        return [$hue < 0 ? $hue + 360 : $hue, $delta / (1 - abs($max + $min - 1))];
    }
}
