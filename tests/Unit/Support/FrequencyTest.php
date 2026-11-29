<?php

namespace Tests\Unit\Support;

use App\Support\Frequency;
use InvalidArgumentException;
use Tests\TestCase;

final class FrequencyTest extends TestCase
{
    public function test_jadwal_harian_dan_mingguan(): void
    {
        $this->assertSame('2026-11-30', Frequency::next('daily', '2026-11-29')->toDateString());
        $this->assertSame('2026-12-06', Frequency::next('weekly', '2026-11-29')->toDateString());
    }

    public function test_jadwal_bulanan_menyesuaikan_akhir_bulan(): void
    {
        $this->assertSame('2026-02-28', Frequency::next('monthly', '2026-01-31', 31)->toDateString());
        $this->assertSame('2028-02-29', Frequency::next('monthly', '2028-01-31', 31)->toDateString());
        $this->assertSame('2026-03-31', Frequency::next('monthly', '2026-02-28', 31)->toDateString());
    }

    public function test_jadwal_tahunan_menyesuaikan_tahun_kabisat(): void
    {
        $this->assertSame('2029-02-28', Frequency::next('yearly', '2028-02-29')->toDateString());
    }

    public function test_kemunculan_pertama_pada_atau_setelah_tanggal_mulai(): void
    {
        $this->assertSame('2026-01-05', Frequency::firstOnOrAfter('monthly', '2026-01-01', 5)->toDateString());
        $this->assertSame('2026-01-05', Frequency::firstOnOrAfter('monthly', '2026-01-05', 5)->toDateString());
        $this->assertSame('2026-02-05', Frequency::firstOnOrAfter('monthly', '2026-01-06', 5)->toDateString());
    }

    public function test_frekuensi_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Frequency::next('quarterly', '2026-11-29');
    }

    public function test_label_frekuensi_dalam_bahasa_indonesia(): void
    {
        $this->assertSame('Harian', Frequency::label('daily'));
        $this->assertSame('Mingguan', Frequency::label('weekly'));
        $this->assertSame('Bulanan', Frequency::label('monthly'));
        $this->assertSame('Tahunan', Frequency::label('yearly'));
    }
}
