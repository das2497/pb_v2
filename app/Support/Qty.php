<?php

namespace App\Support;

/**
 * carts.qty is DECIMAL(…, 2), so it comes back as "0.50" / "8.00".
 * Shown to users without the trailing zeros: 0.5, 8, 2.25, 4.5.
 * No thousands separator, so the value also works in <input type="number">.
 */
class Qty
{
    public static function format($qty): string
    {
        if ($qty === null || $qty === '') {
            return '';
        }

        return rtrim(rtrim(number_format((float) $qty, 2, '.', ''), '0'), '.');
    }
}
