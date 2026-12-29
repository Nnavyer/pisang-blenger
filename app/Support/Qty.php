<?php

namespace App\Support;

/**
 * Helper format angka stok/harga untuk tampilan.
 * Contoh: 200.00 -> "200", 12.50 -> "12,5", 5000 -> "5.000"
 */
class Qty
{
    public static function format(float|int|string|null $value): string
    {
        $text = number_format((float) $value, 2, ',', '.');

        if (str_ends_with($text, ',00')) {
            return substr($text, 0, -3);
        }

        return rtrim($text, '0');
    }
}
