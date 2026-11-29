<?php

namespace Tests\Unit\Support;

use App\Support\Money;
use Tests\TestCase;

final class MoneyTest extends TestCase
{
    public function test_memformat_nominal_rupiah(): void
    {
        $this->assertSame('Rp1.234.567', Money::format(1_234_567));
        $this->assertSame('Rp0', Money::format(0));
        $this->assertSame('Rp45.000', Money::format(45_000));
        $this->assertSame('-Rp45.000', Money::format(-45_000));
    }

    public function test_memformat_nominal_tanpa_simbol(): void
    {
        $this->assertSame('1.234.567', Money::formatPlain(1_234_567));
        $this->assertSame('-45.000', Money::formatPlain(-45_000));
    }

    public function test_mengurai_input_pengguna_menjadi_integer(): void
    {
        $this->assertSame(1_234_567, Money::parse('Rp1.234.567'));
        $this->assertSame(1_234_567, Money::parse('1.234.567'));
        $this->assertSame(-45_000, Money::parse('-Rp45.000'));
        $this->assertSame(-45_000, Money::parse('Rp-45.000'));
        $this->assertSame(0, Money::parse(''));
        $this->assertSame(0, Money::parse('abc'));
        $this->assertSame(5_000, Money::parse(5_000));
    }
}
