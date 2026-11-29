<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

final class UiComponentsTest extends TestCase
{
    public function test_tombol_merender_teks_dan_tautan(): void
    {
        $this->blade('<x-ui.button variant="primary">Simpan</x-ui.button>')
            ->assertSee('Simpan');

        $this->blade('<x-ui.button variant="link" href="/transaksi">Lihat semua</x-ui.button>')
            ->assertSee('href="/transaksi"', false);
    }

    public function test_input_menampilkan_label_error_dan_hint(): void
    {
        $this->blade('<x-ui.input name="amount" label="Nominal" :error="$error" hint="Tanpa titik" />', [
            'error' => 'Nominal wajib diisi.',
        ])
            ->assertSee('Nominal')
            ->assertSee('Nominal wajib diisi.')
            ->assertSee('aria-invalid="true"', false);
    }

    public function test_select_merender_opsi(): void
    {
        $this->blade('<x-ui.select name="type" label="Tipe" :options="$options" />', [
            'options' => ['income' => 'Pemasukan', 'expense' => 'Pengeluaran'],
        ])
            ->assertSee('Pemasukan')
            ->assertSee('Pengeluaran');
    }

    public function test_badge_kartu_dan_stat_tile(): void
    {
        $this->blade('<x-ui.badge variant="success">Lunas</x-ui.badge>')->assertSee('Lunas');
        $this->blade('<x-ui.card title="Ringkasan">Isi kartu</x-ui.card>')->assertSee('Ringkasan');
        $this->blade('<x-ui.stat label="Total saldo" value="Rp0" delta="0%" trend="neutral" />')->assertSee('Total saldo');
    }

    public function test_modal_dan_toast_merender_konten(): void
    {
        $this->blade('<x-ui.modal name="hapus" title="Hapus transaksi"><p>Yakin?</p></x-ui.modal>')
            ->assertSee('Hapus transaksi')
            ->assertSee('Tutup dialog');

        $this->blade('<x-ui.toast type="success" message="Transaksi disimpan" />')
            ->assertSee('Transaksi disimpan');
    }

    public function test_empty_state_dan_ikon(): void
    {
        $this->blade('<x-ui.empty-state title="Belum ada transaksi" description="Mulai catat pengeluaran." />')
            ->assertSee('Belum ada transaksi')
            ->assertSee('Mulai catat pengeluaran.');

        $this->blade('<x-ui.icon name="home" />')->assertSee('<svg', false);
    }

    public function test_pagination_menampilkan_rentang_data(): void
    {
        $paginator = new LengthAwarePaginator(range(1, 20), 45, 20, 2, ['path' => '/transactions']);

        $this->blade('<x-ui.pagination :paginator="$paginator" />', ['paginator' => $paginator])
            ->assertSee('21–40 dari 45');
    }
}
