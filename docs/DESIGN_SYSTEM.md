# Design System — Saku

| Item | Keterangan |
| --- | --- |
| Dokumen | Pedoman visual & komponen UI |
| Versi | 1.0 |
| Status | Draft — menunggu review |
| Tanggal | 29 November 2026 |
| Arah desain | Minimalis, bersih, tenang — **primary navy blue** |
| Acuan | `docs/PRD.md` (kebutuhan & NFR), `docs/ARCHITECTURE.md` §12 (frontend) |
| Implementasi | Tailwind CSS + Flowbite + Alpine.js + Blade component |

> Dokumen ini adalah **sumber kebenaran tunggal** untuk warna, tipografi, spacing, dan komponen visual. Jangan menulis nilai warna/spacing baru langsung di Blade. Bila sebuah nilai belum ada di sini, tambahkan tokennya di dokumen ini lebih dulu.

---

## 1. Prinsip Desain

Aplikasi keuangan dipakai berulang setiap hari, sering untuk hal yang tidak menyenangkan (uang habis, tagihan menunggak). Desainnya harus terasa tenang, jujur, dan cepat dibaca — bukan meriah.

| # | Prinsip | Konsekuensi praktis |
| --- | --- | --- |
| 1 | **Tenang, bukan ramai** | Satu warna aksen (navy), sisanya netral. Tanpa gradient dekoratif, tanpa ilustrasi besar. |
| 2 | **Angka adalah bintang** | Tipografi tabular, angka rata kanan, kontras tinggi pada nominal; elemen dekoratif ditekan. |
| 3 | **Garis, bukan bayangan** | Pemisah memakai border 1px netral; shadow hanya untuk elemen melayang (dropdown, modal, toast). |
| 4 | **Hierarki lewat ukuran & jarak** | Bukan lewat warna-warni. Heading gelap, body lebih terang, jarak antarkelompok 24–32px. |
| 5 | **Konsisten lebih penting daripada variatif** | Satu komponen untuk satu peran. Tombol "Simpan" selalu tampil sama di seluruh aplikasi. |
| 6 | **Satu aksi utama per layar** | Setiap halaman punya satu tombol primary; sisanya secondary/ghost. |

**Yang sengaja dihindari:** glassmorphism, gradient ungu-biru, emoji sebagai ikon, border radius besar (>16px) di kartu, animasi bouncy, warna status sebagai satu-satunya pembeda makna.

---

## 2. Warna

### 2.1 Palet Primary — Navy Blue

| Token | Hex | Penggunaan |
| --- | --- | --- |
| `primary-50` | `#F2F6FC` | Latar kartu terpilih, highlight baris aktif |
| `primary-100` | `#E1EAF7` | Latar badge/tag navy, latar ikon dalam kotak |
| `primary-200` | `#C3D5EC` | Border lembut pada elemen aktif |
| `primary-300` | `#9DB8DC` | **Teks primary di dark mode**, garis grafik |
| `primary-400` | `#6F92C4` | Garis grafik, state disabled tombol primary |
| `primary-500` | `#4A6DA6` | Tombol primary (dark mode), focus ring |
| `primary-600` | `#335286` | Hover tombol primary, link |
| `primary-700` | `#24406B` | **Tombol primary default**, seri utama grafik |
| `primary-800` | `#182F50` | Sidebar, header gelap |
| `primary-900` | `#0E2138` | Brand navy, judul di atas latar terang |
| `primary-950` | `#081626` | Latar dark mode |

**Aturan pemakaian primary:**
- Tombol primary: latar `primary-700`, teks putih, hover `primary-600`, active `primary-800`.
- Link inline: `primary-700` + underline saat hover.
- Jangan memakai primary untuk keseluruhan latar halaman — hanya aksen, tombol, sidebar, dan header.
- Maksimal **1 tombol primary per area pandang**.

### 2.2 Palet Netral

| Token | Hex | Penggunaan |
| --- | --- | --- |
| `neutral-0` | `#FFFFFF` | Permukaan kartu, modal, tabel |
| `neutral-50` | `#F8FAFC` | Latar halaman, hover baris tabel |
| `neutral-100` | `#F1F5F9` | Latar input disabled, latar header tabel |
| `neutral-200` | `#E2E8F0` | **Border default** (kartu, input, tabel) |
| `neutral-300` | `#CBD5E1` | Border kuat, garis pemisah |
| `neutral-400` | `#94A3B8` | Ikon non-esensial, placeholder |
| `neutral-500` | `#64748B` | Teks sekunder, label, metadata |
| `neutral-600` | `#475569` | Teks body sekunder (aman untuk teks kecil) |
| `neutral-700` | `#334155` | Teks body utama |
| `neutral-900` | `#0F172A` | Heading, nominal utama |
| `neutral-950` | `#020617` | Teks di atas latar sangat terang |

### 2.3 Warna Semantik

| Peran | Base | Latar lembut | Border | Teks di latar lembut |
| --- | --- | --- | --- | --- |
| Sukses / pemasukan | `#15803D` | `#F0FDF4` | `#BBF7D0` | `#14532D` |
| Bahaya / pengeluaran | `#B91C1C` | `#FEF2F2` | `#FECACA` | `#7F1D1D` |
| Peringatan | `#B45309` | `#FFFBEB` | `#FDE68A` | `#78350F` |
| Info | `#335286` | `#F2F6FC` | `#C3D5EC` | `#0E2138` |

**Arti warna pada konteks keuangan:**
- **Hijau** = uang masuk (pemasukan, piutang dibayar, anggaran aman).
- **Merah** = uang keluar (pengeluaran, hutang, anggaran terlampaui).
- **Abu** = netral/perpindahan (transfer, saldo awal, arsip).
- **Jangan** memakai merah untuk sekadar "perhatian" bila itu bukan pengeluaran/kesalahan.

### 2.4 Kontras (WCAG AA)

| Kombinasi | Rasio | Status |
| --- | --- | --- |
| `neutral-900` di `neutral-0` | ±17:1 | AAA |
| `neutral-700` di `neutral-0` | ±10:1 | AAA |
| `neutral-500` di `neutral-0` | ±4,8:1 | AA (teks ≥14px) |
| Putih di `primary-700` | ±10,4:1 | AAA |
| Putih di `primary-600` | ±7,7:1 | AAA |
| Putih di `primary-500` | ±5,2:1 | AA |
| `primary-700` di `primary-50` | ±9,5:1 | AAA |
| `primary-300` di `neutral-0` | ±2,4:1 | **Hanya dekoratif — bukan teks** |

Kaidah: setiap teks informatif minimal 4,5:1. Warna `primary-400`/`neutral-400` hanya untuk elemen non-esensial.

### 2.5 Dark Mode

| Token | Light | Dark |
| --- | --- | --- |
| `bg` | `#F8FAFC` | `#081626` |
| `surface` | `#FFFFFF` | `#0E1727` |
| `surface-raised` | `#FFFFFF` | `#13203A` |
| `border` | `#E2E8F0` | `#1D2C46` |
| `border-strong` | `#CBD5E1` | `#2A3D5D` |
| `text` | `#0F172A` | `#E7EEF9` |
| `text-muted` | `#64748B` | `#9AAEC9` |
| `primary` | `#24406B` | `#4A6DA6` |
| `primary-hover` | `#335286` | `#5A7DB6` |
| `primary-text` | `#24406B` | `#9DB8DC` |

- Strategi Tailwind: `darkMode: 'class'` pada `<html>`, preferensi disimpan di `localStorage`, default mengikuti `prefers-color-scheme`.
- Di dark mode, **jangan** menaikkan kecerahan semua warna — pakai surface bertingkat (`bg` → `surface` → `surface-raised`).
- Grafik memakai palet versi dark (lebih terang 2 tingkat).

---

## 3. Tipografi

### 3.1 Keluarga Font

```text
Inter, ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif
```

- **Inter** (self-host, `font-display: swap`) adalah pilihan utama untuk tampilan bersih dan angka yang rapi.
- Bila Inter tidak dipasang, stack jatuh ke `system-ui` dan tampilan tetap konsisten — tidak ada layout yang bergantung pada font.
- Tidak memakai font dari CDN eksternal (privasi & performa).
- Angka uang memakai `font-variant-numeric: tabular-nums` (kelas Tailwind `tabular-nums`) agar kolom nominal sejajar.

### 3.2 Skala

| Token | Ukuran/Line-height | Weight | Penggunaan |
| --- | --- | --- | --- |
| `text-display` | 30 / 38 px | 600 | Nominal besar di dashboard |
| `text-h1` | 24 / 32 px | 600 | Judul halaman |
| `text-h2` | 20 / 28 px | 600 | Judul seksi/kartu besar |
| `text-h3` | 16 / 24 px | 600 | Judul kartu, label grup |
| `text-body` | 15 / 24 px | 400 | Teks utama (form, paragraf) |
| `text-body-sm` | 14 / 20 px | 400 | Tabel, metadata, helper |
| `text-caption` | 12 / 16 px | 500 | Label kecil, badge, satuan |
| `text-money` | 24 / 32 px | 600 | Nominal pada kartu statistik |
| `text-money-sm` | 14 / 20 px | 500 | Nominal di dalam tabel |

Aturan:
- Maksimal **3 ukuran teks per layar** (judul, body, caption) — hindari campuran acak.
- `letter-spacing` normal, kecuali `text-display` memakai `-0.02em` agar tidak renggang.
- Tidak memakai `uppercase` untuk kalimat; hanya untuk label tabel berukuran caption dengan `tracking-wide`.

---

## 4. Spacing, Radius, Border, Shadow

### 4.1 Spacing

Basis 4px. Nilai yang dipakai: `4 · 8 · 12 · 16 · 20 · 24 · 32 · 40 · 48 · 64`.

| Konteks | Nilai |
| --- | --- |
| Padding halaman (mobile / desktop) | 20 / 32 px |
| Gap antar-seksi | 24 / 32 px |
| Padding kartu | 20 / 24 px |
| Gap antar-kartu di grid | 16 / 24 px |
| Jarak label → input | 8 px |
| Jarak input → pesan error | 6 px |
| Jarak antar-field form | 20 px |
| Tinggi baris tabel | 48 px |

### 4.2 Radius

| Token | Nilai | Penggunaan |
| --- | --- | --- |
| `rounded-sm` | 6 px | Badge, chip kecil |
| `rounded-md` | 8 px | Tombol, input, select |
| `rounded-lg` | 12 px | Kartu, panel, tabel wrapper |
| `rounded-xl` | 16 px | Modal, drawer |
| `rounded-full` | 9999 px | Avatar, dot, badge status |

### 4.3 Border & Shadow

- Border default: `1px solid neutral-200` (`#E2E8F0`). Di dark mode `#1D2C46`.
- **Kartu tidak memakai shadow** — hanya border. Ini yang membuat tampilan terasa bersih.
- Shadow hanya untuk elemen melayang:

| Elemen | Shadow |
| --- | --- |
| Dropdown / popover | `0 4px 12px rgba(15,23,42,0.08)` |
| Toast | `0 8px 24px rgba(15,23,42,0.12)` |
| Modal | `0 24px 48px rgba(15,23,42,0.18)` |

- Tidak ada `box-shadow` berwarna, tidak ada glow.

---

## 5. Layout & Grid

### 5.1 Kerangka Aplikasi

```text
┌──────────────┬──────────────────────────────────────────────┐
│ Sidebar      │ Topbar (judul halaman · periode · tambah · 🔔)│
│ 240px fixed  ├──────────────────────────────────────────────┤
│ navy-800     │ Konten: max-w-[1200px], padding 32px         │
│              │                                              │
└──────────────┴──────────────────────────────────────────────┘
```

| Area | Ketentuan |
| --- | --- |
| Sidebar (expand) | 240px, latar `primary-800`, teks `primary-100`, item aktif `primary-700` + indikator 3px `primary-300` |
| Sidebar (collapse) | Rail ikon 72px; label disembunyikan, ikon 24px terpusat, tooltip saat hover/fokus, state disimpan di `localStorage`, tombol toggle di topbar |
| Sidebar mobile | Drawer overlay 280px (selalu expand), tutup dengan Esc/klik overlay |
| Topbar | Tinggi 64px, sticky, latar `surface` + border bawah |
| Konten | `max-width: 1200px`, margin auto, padding 20/32px |
| Grid konten | 12 kolom, gap 24px |

### 5.2 Breakpoint

| Nama | Lebar | Perilaku |
| --- | --- | --- |
| `sm` | ≥ 640px | Form 2 kolom kecil, tabel tetap scroll horizontal |
| `md` | ≥ 768px | Grid statistik 2 kolom, filter bar satu baris |
| `lg` | ≥ 1024px | Sidebar tampil permanen; collapse (rail 72px) jadi default di 1024–1279px, grid 12 kolom aktif |
| `xl` | ≥ 1280px | Sidebar expand 240px (default), konten maksimal 1200px, whitespace lebih lega |

Aturan responsif:
- Tidak ada horizontal scroll pada viewport 360px (kecuali tabel, yang dibungkus `overflow-x-auto` dengan indikator gradien halus).
- Aksi utama pada mobile berada di **bawah** (sticky action bar), bukan di kanan atas.

### 5.3 Blueprint Halaman

| Halaman | Susunan |
| --- | --- |
| Dashboard | 1 baris 4 stat tile (3 kolom di tablet, 1 di mobile) → grafik tren (8 col) + ringkasan anggaran (4 col) → panel "Perlu perhatian" + transaksi terbaru |
| Daftar transaksi | Page header (judul + tombol primary) → filter bar → tabel → pagination; subtotal di footer tabel |
| Form transaksi | Kolom utama 8 (field) + kolom samping 4 (ringkasan dampak saldo & anggaran) |
| Detail hutang | Header ringkas (sisa, status, jatuh tempo) → riwayat pembayaran → form bayar (modal) |
| Laporan | Filter periode → 3 stat tile → grafik utama → tabel rincian per kategori |
| Pengaturan | Daftar kartu seksi vertikal, lebar maksimal 720px |

---

## 6. Ikonografi

- Set ikon: **Heroicons (outline 24px, solid 20px)** — sudah tersedia sebagai komponen Blade dari Laravel Breeze, tidak perlu paket tambahan.
- Ukuran: 16px (inline teks), 20px (tombol), 24px (navigasi).
- `stroke-width` 1.5px, warna mengikuti `currentColor`.
- Ikon **selalu** disertai label teks, kecuali tombol ikon murni yang wajib punya `aria-label` + `title`.
- Emoji tidak dipakai sebagai ikon antarmuka.
- Ikon kategori transaksi memakai pemetaan tetap (nama ikon disimpan di `categories.icon`), bukan input bebas.

---

## 7. Komponen

Penamaan Blade: `resources/views/components/ui/{nama}.blade.php` → dipakai `x-ui.{nama}`.
Semua varian wajib didefinisikan di sini; varian di luar daftar ini tidak boleh muncul di halaman.

### 7.1 Tombol

| Varian | Latar | Teks | Border | Penggunaan |
| --- | --- | --- | --- | --- |
| `primary` | `primary-700` | putih | — | 1 aksi utama per layar |
| `secondary` | `neutral-0` | `neutral-700` | `neutral-200` | Aksi pendukung (Batal, Filter) |
| `ghost` | transparan | `neutral-600` | — | Aksi dalam tabel, ikon |
| `danger` | `#B91C1C` | putih | — | Hapus permanen (dengan konfirmasi) |
| `link` | — | `primary-700` | — | Navigasi inline |

| Ukuran | Tinggi | Padding-x | Teks |
| --- | --- | --- | --- |
| `sm` | 32px | 12px | 14px |
| `md` (default) | 40px | 16px | 14px |
| `lg` | 48px | 20px | 15px |

State: default → hover (gelap 1 tingkat / `neutral-50`) → active → focus-visible (`ring-2 ring-primary-500 ring-offset-2`) → disabled (opasitas 50, `cursor-not-allowed`) → loading (spinner 16px + label "Menyimpan…", tombol nonaktif).

```blade
{{-- contoh kelas, bukan komponen final --}}
class="inline-flex h-10 items-center gap-2 rounded-md bg-primary-700 px-4 text-sm font-medium
       text-white transition-colors hover:bg-primary-600 focus-visible:ring-2
       focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:opacity-50"
```

### 7.2 Input & Form

- Label **di atas** input, 14px `neutral-700`, wajib ditandai `*` dengan teks bantuan "wajib diisi" (bukan hanya bintang).
- Tinggi input 40px, radius 8px, border `neutral-200`, latar `neutral-0`.
- Focus: border `primary-500` + `ring-2 ring-primary-100`, tanpa mengubah ukuran layout.
- Placeholder hanya contoh format (contoh: `0`), bukan instruksi.
- Helper text 12px `neutral-500`, di bawah input.
- Error: border `#FECACA` + latar `#FEF2F2`, pesan 12px `#B91C1C` dengan ikon 14px, dihubungkan via `aria-describedby`.
- Field disabled: latar `neutral-100`, teks `neutral-500`, `cursor-not-allowed`.
- Satu kolom per baris pada mobile; dua kolom hanya untuk pasangan yang memang berhubungan (tanggal & akun).

| Komponen | Catatan khusus |
| --- | --- |
| `money-input` | Tampil `Rp1.234.567` saat blur; mengirim integer mentah lewat hidden input; `inputmode="numeric"` |
| `select` | Chevron 16px di kanan, opsi placeholder "Pilih …" dengan `disabled selected` |
| `date-picker` | Native `input[type=date]` (tanpa library) agar ringan & aksesibel |
| `checkbox` / `radio` | 16px, aksen `primary-700`, label dapat diklik |
| `toggle` | 36×20px, aktif `primary-700`; hanya untuk pengaturan on/off |

### 7.3 Kartu

- Latar `surface`, border 1px `neutral-200`, radius 12px, padding 20/24px, tanpa shadow.
- Judul kartu 16px semibold + aksi kanan (link "Lihat semua") 14px.
- Kartu statistik: label caption `neutral-500` → nominal `text-money` tabular → delta 12px berwarna semantik + ikon panah.
- Kartu terpilih/aktif: border `primary-200` + latar `primary-50` (light) — bukan shadow tebal.

### 7.4 Tabel

- Header: 12px, `uppercase`, `tracking-wide`, `neutral-500`, latar `neutral-50`, tinggi 40px.
- Baris: 48px, border bawah `neutral-200`, hover `neutral-50`.
- Kolom nominal **rata kanan** dan `tabular-nums`; kolom aksi rata kanan.
- Tanpa zebra stripe — pemisah cukup garis tipis.
- Status memakai badge (§7.5), bukan teks berwarna mentah.
- Di mobile: tabel dapat di-scroll horizontal; kolom utama (tanggal, kategori, nominal) tetap terlihat lebih dulu.
- Footer tabel: subtotal pemasukan/pengeluaran periode, tebal, dipisah border atas.
- Aksi baris: ikon 20px (edit, hapus) dengan `aria-label`, atau menu `⋯` bila lebih dari 2 aksi.

### 7.5 Badge & Status

| Jenis | Latar | Teks | Contoh |
| --- | --- | --- | --- |
| Netral | `neutral-100` | `neutral-700` | "Manual", "Diarsipkan" |
| Sukses | `#F0FDF4` | `#14532D` | "Lunas" |
| Peringatan | `#FFFBEB` | `#78350F` | "Jatuh tempo 3 hari" |
| Bahaya | `#FEF2F2` | `#7F1D1D` | "Terlambat", "Terlampaui" |
| Info | `primary-50` | `primary-900` | "Otomatis" |

Bentuk `rounded-full`, padding 4×10px, teks 12px medium, tanpa ikon (kecuali status terlambat). **Status tidak boleh dibedakan hanya lewat warna** — selalu ada teks.

### 7.6 Modal & Konfirmasi

- Lebar 480px (form pendek) / 640px (form panjang), radius 16px, padding 24px.
- Overlay `rgba(8,22,38,0.48)` + blur 2px (opsional).
- Header: judul 18px semibold + tombol tutup 20px.
- Footer: aksi kanan, `secondary` di kiri `primary` (atau `danger` untuk hapus).
- Fokus terkunci di dalam modal, `Esc` menutup, fokus kembali ke pemicu setelah tutup.
- Konfirmasi hapus wajib menyebut objeknya: "Hapus transaksi **Makan siang Rp45.000**?" + tombol "Ya, hapus".

### 7.7 Toast & Alert

| Jenis | Posisi | Durasi |
| --- | --- | --- |
| Toast sukses | kanan bawah (desktop), atas (mobile) | 4 detik, bisa ditutup |
| Toast gagal | sama | tetap sampai ditutup |
| Alert inline | di atas form/konten terkait | sesuai konteks |

Toast memuat ikon status + pesan singkat + aksi opsional (mis. "Urungkan" untuk hapus). Maksimal 3 toast bertumpuk.

Pengecualian durasi: toast **tanpa** aksi = 4 detik; toast **dengan** aksi "Urungkan" = 8 detik agar sempat dibaca dan diklik.

### 7.8 Empty State

Struktur wajib: ikon 40px `neutral-400` → judul 16px semibold → deskripsi 14px `neutral-500` (maks. 2 baris) → tombol primary (kecuali memang tidak ada aksi).

Contoh copy:
- Belum ada transaksi bulan ini — "Mulai catat pengeluaran pertama Anda agar laporan bulan ini terisi."
- Anggaran belum diatur — "Tetapkan anggaran per kategori untuk memantau pengeluaran."
- Tidak ada hasil filter — "Tidak ada transaksi yang cocok. Coba ubah periode atau kata kunci." + tombol "Reset filter".

### 7.9 Loading

- Halaman: skeleton 3 baris abu-abu dengan `animate-pulse` (bukan spinner layar penuh).
- Tombol aksi: spinner 16px + label berubah ("Menyimpan…") + `disabled`.
- Grafik: placeholder kotak dengan tinggi sama agar layout tidak melompat.
- Hindari spinner yang berputar > 1 detik untuk aksi yang seharusnya instan.

### 7.10 Pagination

- Tombol Sebelumnya/Berikutnya (32px) + indikator "1–20 dari 148".
- Nomor halaman maksimal 5 tombol; halaman aktif memakai latar `primary-700` teks putih.
- Pagination tidak ditampilkan bila data ≤ 1 halaman.

### 7.11 Progress & Grafik Batang

- Track `neutral-100`, isi `primary-700`; warna berubah ke `#B45309` pada ≥80% dan `#B91C1C` pada ≥100% (anggaran).
- Tinggi 8px, `rounded-full`, tanpa animasi saat halaman dimuat (cukup transisi 200ms saat nilai berubah).
- Selalu disertai teks angka: "Rp1.200.000 dari Rp1.500.000 (80%)".

### 7.12 Navigasi Sidebar

- Grup menu: **Utama** (Dashboard, Transaksi), **Perencanaan** (Anggaran, Tabungan, Tagihan), **Kewajiban** (Hutang/Piutang), **Analisis** (Laporan), lalu **Pengaturan** di bawah.
- Item: tinggi 40px, ikon 20px + label 14px, radius 8px, jarak antar-item 4px.
- Item aktif: latar `primary-700`, teks putih, indikator kiri 3px `primary-300`.
- Menu dengan badge jumlah (mis. tagihan jatuh tempo) memakai badge kecil di kanan.

---

## 8. Visualisasi Data

### 8.1 Palet Grafik

Urutan seri (maksimal 6 kategori, sisanya digabung menjadi "Lainnya"):

```text
#24406B  →  #4A6DA6  →  #9DB8DC  →  #64748B  →  #0F766E  →  #B45309
```

- Gunakan urutan ini secara konsisten; jangan mengacak warna per render (kategori yang sama harus selalu berwarna sama).
- Warna semantik (hijau/merah) hanya untuk seri pemasukan/pengeluaran, bukan untuk kategori biasa.
- Dark mode: naikkan kecerahan setiap warna 2 tingkat (contoh `#24406B` → `#6F92C4`).

### 8.2 Aturan Grafik

| Grafik | Jenis | Aturan |
| --- | --- | --- |
| Tren 6 bulan | Line | Maksimal 2 garis (masuk/keluar), area fill 10% opasitas |
| Komposisi kategori | Donut | Maksimal 6 irisan + "Lainnya", legenda di kanan (mobile: bawah) |
| Anggaran vs realisasi | Horizontal bar | Satu warna per baris, penanda garis putus-putus di 100% |
| Arus kas per akun | Bar berpasangan | Tanpa 3D, tanpa shadow |

Detail wajib: sumbu Y diawali 0, gridline horizontal tipis `neutral-200`, label sumbu 12px `neutral-500`, tooltip menampilkan format `Rp1.234.567`, tanpa judul grafik di dalam canvas (judul ada di kartu), dan **selalu ada alternatif tabel** (toggle "Lihat tabel") untuk aksesibilitas.

---

## 9. Motion

| Interaksi | Durasi | Easing |
| --- | --- | --- |
| Hover/fokus warna | 120ms | `ease-out` |
| Buka/tutup dropdown | 150ms | `ease-out` |
| Modal/drawer | 200ms | `ease-out` |
| Progress berubah | 200ms | `ease-out` |

- Tidak ada animasi masuk untuk konten halaman (menghindari layout shift).
- Hormati `prefers-reduced-motion: reduce` → semua transisi menjadi 0ms.
- Animasi hanya untuk memberi umpan balik, bukan dekorasi.

---

## 10. Aksesibilitas

- Kontras teks minimal 4,5:1 (lihat §2.4); teks besar minimal 3:1.
- Semua input punya `<label for>`; error dihubungkan `aria-describedby` + `aria-invalid`.
- Tombol ikon murni wajib `aria-label` yang deskriptif ("Hapus transaksi").
- Fokus terlihat jelas: `ring-2` `primary-500` + `offset-2`; jangan menghapus `outline` tanpa pengganti.
- Target sentuh minimal 44×44px pada mobile.
- Urutan tab mengikuti urutan visual; tidak ada `tabindex` positif.
- Skip link "Lewati ke konten utama" di awal halaman.
- Status tidak boleh disampaikan hanya lewat warna — selalu ada teks/ikon.
- Grafik punya alternatif tabel.
- Bahasa halaman: `<html lang="id">`.

---

## 11. Konten & Penulisan

| Aspek | Ketentuan | Contoh |
| --- | --- | --- |
| Bahasa | Indonesia, sapaan netral ("Anda") | "Transaksi berhasil disimpan." |
| Tombol | Kata kerja + objek, tanpa tanda baca | "Simpan transaksi", "Tambah anggaran" |
| Judul halaman | Kata benda singkat | "Transaksi", "Anggaran November 2026" |
| Mata uang | `Rp` tanpa spasi, pemisah ribuan titik | `Rp1.234.567` |
| Nominal negatif | Tanda minus sebelum `Rp` | `-Rp45.000` |
| Tanggal | `29 Nov 2026` (daftar), `29 November 2026` (detail) | — |
| Periode | `November 2026` | — |
| Kosong | Jelaskan penyebab + aksi berikutnya | lihat §7.8 |
| Error validasi | Sebut field dan cara memperbaiki | "Nominal harus lebih dari 0." |
| Konfirmasi destruktif | Sebut objek & akibat | "Hapus transaksi Makan siang? Tindakan ini tidak bisa dibatalkan." |

Hindari: "Oops!", "Ups!", "Error 500", istilah teknis di pesan pengguna, dan tanda seru berlebihan.

---

## 12. Do & Don't

| ✅ Lakukan | ❌ Hindari |
| --- | --- |
| Border 1px sebagai pemisah | Shadow tebal di setiap kartu |
| Satu tombol primary per layar | Tiga tombol berwarna sama bersaing |
| Angka rata kanan & tabular | Nominal rata kiri dengan lebar kolom berubah-ubah |
| Warna semantik sesuai makna uang | Hijau untuk tombol hapus, merah untuk tombol simpan |
| Ikon + label teks | Ikon tanpa keterangan |
| Spacing dari skala 4px | `mt-[13px]` dan nilai acak lain |
| Dark mode dengan surface bertingkat | Dark mode hitam pekat `#000` |
| Grafik sederhana + tabel pendamping | Grafik 3D atau pie dengan 12 irisan |
| Empty state dengan aksi | Halaman kosong tanpa penjelasan |

---

## 13. Implementasi Tailwind

### 13.1 Token sebagai CSS Variable

```css
:root {
    --color-primary-50:  #F2F6FC;
    --color-primary-100: #E1EAF7;
    --color-primary-200: #C3D5EC;
    --color-primary-300: #9DB8DC;
    --color-primary-400: #6F92C4;
    --color-primary-500: #4A6DA6;
    --color-primary-600: #335286;
    --color-primary-700: #24406B;
    --color-primary-800: #182F50;
    --color-primary-900: #0E2138;
    --color-primary-950: #081626;

    --color-bg:            #F8FAFC;
    --color-surface:       #FFFFFF;
    --color-border:        #E2E8F0;
    --color-text:          #0F172A;
    --color-text-muted:    #64748B;

    --color-income:        #15803D;
    --color-expense:       #B91C1C;
    --color-warning:       #B45309;

    --radius-card: 12px;
    --shadow-dropdown: 0 4px 12px rgb(15 23 42 / 0.08);
    --shadow-modal:    0 24px 48px rgb(15 23 42 / 0.18);
}

.dark {
    --color-bg:            #081626;
    --color-surface:       #0E1727;
    --color-surface-raised:#13203A;
    --color-border:        #1D2C46;
    --color-text:          #E7EEF9;
    --color-text-muted:    #9AAEC9;
}
```

Pemetaan ke Tailwind mengikuti versi yang **benar-benar terpasang**:
- Tailwind v3 → `theme.extend.colors` di `tailwind.config.js`.
- Tailwind v4 → blok `@theme` di `resources/css/app.css`.

Jangan menulis hex langsung di Blade (`bg-[#24406B]`); gunakan `bg-primary-700` atau `bg-surface`.

### 13.2 Konvensi Kelas

- Urutan kelas: layout → box → tipografi → warna → state.
- Gunakan `gap` (bukan margin) untuk jarak antar-anak flex/grid.
- Tidak membuat kelas CSS kustom kecuali untuk pola yang benar-benar berulang; utamakan komponen Blade.
- Flowbite dipakai sebagai basis komponen (modal, dropdown, tooltip) dengan token warna dari §2 — bukan warna defaultnya.
- Dark mode: `dark:bg-surface dark:border-border dark:text-text`.

### 13.3 Token Semantik di Blade

| Kebutuhan | Kelas |
| --- | --- |
| Latar halaman | `bg-neutral-50 dark:bg-primary-950` |
| Permukaan kartu | `bg-white dark:bg-primary-900 border border-neutral-200 dark:border-primary-800 rounded-lg` |
| Teks utama | `text-neutral-900 dark:text-neutral-100` |
| Teks sekunder | `text-neutral-500 dark:text-primary-300` |
| Nominal pemasukan | `text-income` |
| Nominal pengeluaran | `text-expense` |

> Token `income`, `expense`, `surface`, dan `border` wajib didaftarkan di konfigurasi Tailwind sebelum dipakai (lihat §13.1). Selama belum terdaftar, gunakan token palet di §2 — jangan menulis hex bebas di Blade.

---

## 14. Pemetaan Komponen per Halaman

| Halaman | Komponen utama |
| --- | --- |
| Login / reset password | Kartu auth terpusat (maks. 400px), input, tombol primary, alert error |
| Dashboard | Stat tile, line chart, progress anggaran, badge status, list transaksi ringkas, panel "Perlu perhatian" |
| Transaksi (daftar) | Page header, filter bar, tabel, badge tipe, pagination, empty state |
| Transaksi (form) | Form 2 kolom, money-input, date-picker, select kategori, panel ringkasan dampak, sticky action bar di mobile |
| Anggaran | Kartu per kategori, progress bar, badge peringatan, modal set nominal |
| Tabungan | Kartu target, progress bar, timeline kontribusi, modal tambah kontribusi |
| Hutang/Piutang | Tabel status, badge lunas/terlambat, detail dengan riwayat pembayaran, modal bayar |
| Tagihan berulang | Kartu jadwal, badge frekuensi, toggle aktif/jeda, modal tambah |
| Laporan | Filter periode, segmented tab, chart + tabel, tombol ekspor |
| Pengaturan | Kartu seksi (profil, keamanan, tampilan, data), toggle dark mode, indikator scheduler |

---

## 15. Checklist Kualitas UI (per halaman)

- [ ] Satu aksi primary yang jelas; aksi lain secondary/ghost.
- [ ] Tidak ada horizontal scroll pada 360px.
- [ ] Semua state tersedia: loading, kosong, sukses, error.
- [ ] Nominal memakai format `Rp` dan `tabular-nums`, rata kanan di tabel.
- [ ] Semua ikon punya label atau `aria-label`.
- [ ] Kontras teks ≥ 4,5:1 (uji di light & dark mode).
- [ ] Focus ring terlihat di semua elemen interaktif.
- [ ] Bulk aksi destruktif memakai konfirmasi yang menyebut nama objek.
- [ ] Pesan error menyebut cara memperbaiki, bukan kode teknis.
- [ ] Dark mode tidak memakai `#000` dan tidak menghilangkan border.
- [ ] Grafik punya alternatif tabel.
- [ ] Halaman selesai dimuat < 2 detik (target PRD §5).

---

## 16. Keputusan yang Sudah Diambil

| # | Keputusan | Status |
| --- | --- | --- |
| DS-01 | Font **Inter self-host** (`font-display: swap`) + fallback stack sistem | Disetujui |
| DS-02 | Versi Tailwind mengikuti hasil scaffold (v3 `tailwind.config.js` atau v4 `@theme`) | Disetujui |
| DS-03 | **Flowbite dipakai sebagai basis komponen**, warna di-override dengan token §2 | Disetujui |
| DS-04 | Sidebar **collapsible menjadi rail 72px** — masuk scope V1, bukan ditunda | Disetujui |

Implementasi DS-04:

- Lebar: expand 240px ⇄ collapse 72px, transisi 200ms.
- Default: expand pada ≥1280px, collapse pada 1024–1279px, drawer pada <1024px.
- Rail: ikon 24px terpusat, label tersembunyi secara visual tetapi tetap ada untuk pembaca layar (`sr-only`), tooltip muncul saat hover/fokus.
- Tombol toggle di topbar (ikon panel, `aria-expanded` + `aria-controls`).
- Preferensi disimpan di `localStorage`; berlaku juga untuk item aktif (indikator 3px tetap tampil).
- Pada rail, submenu/kelompok menu ditampilkan lewat tooltip, bukan flyout bertingkat.
