<?php

namespace Tests\Unit;

use App\Support\Qty;
use PHPUnit\Framework\TestCase;

class QtyFormatTest extends TestCase
{
    /** @dataProvider quantities */
    public function test_trailing_zeros_are_removed($raw, string $expected): void
    {
        $this->assertSame($expected, Qty::format($raw));
    }

    public static function quantities(): array
    {
        return [
            ['4.00', '4'],
            ['2.50', '2.5'],
            ['2.25', '2.25'],
            ['4.50', '4.5'],
            ['0.50', '0.5'],
            ['8.00', '8'],
            ['10.00', '10'],
            ['1200.00', '1200'],
            ['0.00', '0'],
            [3, '3'],
            [null, ''],
        ];
    }
}
