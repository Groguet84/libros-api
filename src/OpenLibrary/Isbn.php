<?php

namespace App\OpenLibrary;

final class Isbn
{
    /**
     * Returns the ISBN-13 form of a valid ISBN-10 or ISBN-13, or null when the value is not a valid ISBN.
     * Hyphens and spaces are ignored.
     */
    public static function toIsbn13(string $value): ?string
    {
        $isbn = strtoupper(str_replace(['-', ' '], '', trim($value)));

        if (preg_match('/^\d{13}$/', $isbn)) {
            return self::isbn13CheckDigit(substr($isbn, 0, 12)) === $isbn[12] ? $isbn : null;
        }

        if (!preg_match('/^\d{9}[\dX]$/', $isbn) || !self::isValidIsbn10($isbn)) {
            return null;
        }

        $prefix = '978'.substr($isbn, 0, 9);

        return $prefix.self::isbn13CheckDigit($prefix);
    }

    private static function isValidIsbn10(string $isbn): bool
    {
        $sum = 0;
        for ($i = 0; $i < 10; ++$i) {
            $digit = 'X' === $isbn[$i] ? 10 : (int) $isbn[$i];
            $sum += $digit * (10 - $i);
        }

        return 0 === $sum % 11;
    }

    private static function isbn13CheckDigit(string $first12Digits): string
    {
        $sum = 0;
        for ($i = 0; $i < 12; ++$i) {
            $sum += (int) $first12Digits[$i] * (0 === $i % 2 ? 1 : 3);
        }

        return (string) ((10 - $sum % 10) % 10);
    }
}
