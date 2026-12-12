<?php

namespace App\Support;

use Illuminate\Support\Str;

final class StoreSlug
{
    public const MIN = 3;

    public const MAX = 60;

    public const REGEX = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D';

    public static function normalize(string $value): string
    {
        return Str::slug($value);
    }

    public static function isReserved(string $slug): bool
    {
        return in_array($slug, config('reserved_slugs'), true);
    }

    /** Espera o slug já normalizado. */
    public static function isValid(string $slug): bool
    {
        return strlen($slug) >= self::MIN
            && strlen($slug) <= self::MAX
            && preg_match(self::REGEX, $slug) === 1
            && ! self::isReserved($slug);
    }
}
