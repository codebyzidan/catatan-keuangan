<?php

namespace Tests\Unit\Support;

use App\Support\Period;
use Tests\TestCase;

final class PeriodTest extends TestCase
{
    public function test_membuat_periode_bulanan(): void
    {
        $period = Period::month(2026, 11);

        $this->assertSame('2026-11', $period->key());
        $this->assertSame('2026-11-01', $period->startDate());
        $this->assertSame('2026-11-30', $period->endDate());
        $this->assertSame('November 2026', $period->label());
        $this->assertSame(['2026-11-01', '2026-11-30'], $period->toArray());
    }

    public function test_navigasi_ke_periode_sebelum_dan_sesudah(): void
    {
        $period = Period::month(2026, 1);

        $this->assertSame('2025-12', $period->previous()->key());
        $this->assertSame('2026-02', $period->next()->key());
    }

    public function test_memeriksa_tanggal_dalam_periode(): void
    {
        $period = Period::month(2026, 11);

        $this->assertTrue($period->contains('2026-11-01'));
        $this->assertTrue($period->contains('2026-11-30'));
        $this->assertFalse($period->contains('2026-10-31'));
        $this->assertFalse($period->contains('2026-12-01'));
    }

    public function test_membuat_periode_dari_tanggal(): void
    {
        $this->assertSame('2026-11', Period::fromDate('2026-11-29')->key());
    }
}
