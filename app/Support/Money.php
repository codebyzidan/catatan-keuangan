<?php

namespace App\Support;

final class Money
{
    /**
     * Format nominal rupiah untuk tampilan, contoh: Rp1.234.567 atau -Rp45.000.
     */
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Format nominal tanpa simbol mata uang, contoh: 1.234.567.
     */
    public static function formatPlain(int $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    /**
     * Ubah input pengguna (mis. "Rp1.234.567" atau "-Rp45.000") menjadi integer rupiah.
     */
    public static function parse(string|int|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value;
        }

        $negative = str_contains($value, '-');
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $amount = (int) ($digits === '' ? '0' : $digits);

        return $negative ? -$amount : $amount;
    }
}
