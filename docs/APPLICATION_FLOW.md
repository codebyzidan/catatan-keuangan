# Alur Aplikasi — Saku

| Item | Keterangan |
| --- | --- |
| Dokumen | Alur aplikasi, perjalanan pengguna, dan state entitas |
| Versi | 1.0 |
| Status | Draft — menunggu review |
| Tanggal | 29 November 2026 |
| Acuan | `docs/PRD.md` (FR & user story), `docs/ERD.md` (state data), `docs/ARCHITECTURE.md` (route & service), `docs/DESIGN_SYSTEM.md` (komponen) |

> Dokumen ini menjelaskan **urutan langkah yang dialami pengguna** dan **transisi state data** yang menyertainya. Aturan bisnis tidak boleh ditambah di sini; bila sebuah alur membutuhkan aturan baru, aturan itu harus masuk ke `PRD.md` lebih dulu.

---

## 1. Aktor & Konteks

| Aktor | Hak akses | Catatan |
| --- | --- | --- |
| Pemilik (pengguna) | Seluruh data miliknya | Satu-satunya aktor manusia di V1 |
| Scheduler (sistem) | Membuat transaksi tagihan & notifikasi | Berjalan tanpa interaksi pengguna |
| Admin server (pemilik) | Akses CLI/deploy | Tidak melalui UI aplikasi |

**Konvensi waktu:** semua keputusan "hari ini", "bulan ini", dan "jatuh tempo" memakai zona `Asia/Jakarta`. Tanggal transaksi tidak boleh melebihi hari ini.

---

## 2. Peta Navigasi

```mermaid
flowchart TD
    LOGIN["Login"] --> DASH["Dashboard"]
    DASH --> TX["Transaksi"]
    DASH --> BUD["Anggaran"]
    DASH --> SAV["Tabungan"]
    DASH --> DEBT["Hutang/Piutang"]
    DASH --> BILL["Tagihan Berulang"]
    DASH --> REP["Laporan"]
    DASH --> SET["Pengaturan"]

    TX --> TXN["Form transaksi baru"]
    TX --> TRF["Form transfer"]
    TX --> TXD["Detail/edit transaksi"]

    BUD --> BUDN["Set/ubah anggaran"]
    SAV --> SAVD["Detail target + kontribusi"]
    DEBT --> DEBTD["Detail + riwayat pembayaran"]
    BILL --> BILLN["Form tagihan"]
    REP --> REPE["Ekspor CSV"]
    SET --> NOTIF["Notifikasi"]
    SET --> SEC["Keamanan & sesi"]
```

### 2.1 Daftar Route

| Halaman/Aksi | Method & URI | Controller | Middleware |
| --- | --- | --- | --- |
| Login | `GET/POST /login` | Breeze `AuthenticatedSessionController` | `guest` |
| Logout | `POST /logout` | Breeze | `auth` |
| Lupa/reset password | `GET/POST /forgot-password`, `GET/POST /reset-password/{token}` | Breeze | `guest` |
| Dashboard | `GET /` | `DashboardController@index` | `auth` |
| Daftar transaksi + filter | `GET /transactions` | `TransactionController@index` | `auth` |
| Form pengeluaran/pemasukan | `GET /transactions/create` | `TransactionController@create` | `auth` |
| Simpan transaksi | `POST /transactions` | `TransactionController@store` | `auth` |
| Edit/ubah transaksi | `GET /transactions/{transaction}/edit`, `PUT /transactions/{transaction}` | `TransactionController@edit/update` | `auth` |
| Hapus transaksi | `DELETE /transactions/{transaction}` | `TransactionController@destroy` | `auth` |
| Form transfer | `GET /transfers/create`, `POST /transfers` | `TransferController` | `auth` |
| Hapus transfer | `DELETE /transfers/{transferGroup}` | `TransferController@destroy` | `auth` |
| Akun/dompet | `GET/POST /accounts`, `PUT /accounts/{account}`, `PATCH /accounts/{account}/status` | `AccountController` | `auth` |
| Kategori | `GET/POST /categories`, `PUT /categories/{category}`, `PATCH /categories/{category}/status` | `CategoryController` | `auth` |
| Anggaran | `GET /budgets`, `POST /budgets`, `PUT /budgets/{budget}`, `POST /budgets/copy` | `BudgetController` | `auth` |
| Tabungan | `GET /savings`, `POST /savings`, `GET /savings/{goal}`, `PUT /savings/{goal}` | `SavingsGoalController` | `auth` |
| Kontribusi tabungan | `POST /savings/{goal}/contributions`, `DELETE /savings/{goal}/contributions/{contribution}` | `SavingsContributionController` | `auth` |
| Hutang/piutang | `GET /debts`, `POST /debts`, `GET /debts/{debt}`, `PUT /debts/{debt}` | `DebtController` | `auth` |
| Pembayaran hutang | `POST /debts/{debt}/payments`, `DELETE /debts/{debt}/payments/{payment}` | `DebtPaymentController` | `auth` |
| Tagihan berulang | `GET /bills`, `POST /bills`, `GET /bills/{bill}/edit`, `PUT /bills/{bill}`, `PATCH /bills/{bill}/status` | `RecurringBillController` | `auth` |
| Laporan | `GET /reports` | `ReportController@index` | `auth` |
| Ekspor | `GET /reports/export` | `ReportController@export` | `auth`, `throttle:5,1` |
| Notifikasi | `GET /notifications`, `PATCH /notifications/{id}/read`, `POST /notifications/read-all` | `NotificationController` | `auth` |
| Pengaturan | `GET /settings`, `PUT /settings/profile`, `PUT /settings/password`, `PUT /settings/preferences` | `SettingsController` | `auth` |

---

## 3. Alur Awal (First Run)

### 3.1 Penyiapan akun oleh pemilik sistem

```mermaid
flowchart TD
    A["Deploy & migrate"] --> B["Command app:create-owner<br/>+ seeder akun 'Tunai' & kategori bawaan"]
    B --> C["Pemilik menerima email & password awal<br/>must_change_password = 1"]
    C --> D["Login pertama"]
    D --> E{"Password awal sudah diganti?"}
    E -->|"Belum"| F["Banner tetap di dashboard + Pengaturan:<br/>'Wajib ganti password awal' (tidak memblokir kerja)"]
    E -->|"Sudah"| G["Dashboard normal<br/>must_change_password = 0"]
    F --> G
```

Kategori bawaan yang disiapkan seeder (dapat diubah/dinonaktifkan):

| Tipe | Kategori utama | Subkategori contoh |
| --- | --- | --- |
| `expense` | Makan & Minum | Makan di luar, Belanja bulanan |
| `expense` | Transportasi | BBM, Transportasi online |
| `expense` | Tagihan & Utilitas | Listrik, Internet, Langganan |
| `expense` | Kesehatan, Pendidikan, Hiburan, Lain-lain | — |
| `income` | Gaji, Bonus, Bunga, Pemasukan lain | — |

**Keputusan alur:** registrasi mandiri tidak dibuka (single owner). Tidak ada wizard onboarding; akun "Tunai" sudah tersedia sehingga pengguna bisa langsung mencatat transaksi, dan halaman kosong memakai empty state dengan CTA sesuai `DESIGN_SYSTEM.md` §7.8.

### 3.2 Login pertama → transaksi pertama (≤ 3 langkah)

```mermaid
flowchart LR
    A["Dashboard kosong"] --> B["CTA 'Catat pengeluaran'"]
    B --> C["Form: nominal · kategori · akun · tanggal"]
    C --> D["Simpan"]
    D --> E["Kembali ke daftar transaksi<br/>+ toast 'Transaksi disimpan'"]
    E --> F["Dashboard: saldo & pengeluaran terisi"]
```

Target waktu: ≤ 15 detik dari klik CTA sampai tersimpan (indikator PRD §1).

---

## 4. Alur Autentikasi

### 4.1 Login

```mermaid
flowchart TD
    A["Buka /login"] --> B["Isi email + password"]
    B --> C{"Kredensial valid?"}
    C -->|"Tidak"| D["Pesan umum:<br/>'Email atau password salah'"]
    D --> E{"Percobaan ≥ 5 dalam 15 menit?"}
    E -->|"Ya"| F["429: 'Coba lagi dalam 15 menit'"]
    E -->|"Tidak"| B
    C -->|"Ya"| G["Regenerasi session<br/>catat last_login_at"]
    G --> H{"Ada halaman yang dituju sebelum login?"}
    H -->|"Ya"| I["Redirect ke halaman tersebut"]
    H -->|"Tidak"| J["Dashboard"]
```

Aturan: pesan error tidak membedakan email/password salah; rate limit 5/15 menit; session 120 menit idle.

### 4.2 Lupa password

`/forgot-password` → submit email → sistem **selalu** menampilkan "Jika email terdaftar, tautan reset telah dikirim" (tidak membocorkan keberadaan email) → email berisi tautan berlaku 60 menit → `/reset-password/{token}` → isi password baru + konfirmasi → semua session lain diinvalidasi → login ulang.

### 4.3 Ganti password & sesi

Pengaturan → Keamanan → isi password lama + baru → simpan → sesi perangkat lain diakhiri → toast "Password diperbarui. Perangkat lain perlu login ulang."

---

## 5. Alur Transaksi Harian

### 5.1 Catat pengeluaran (FR-06)

```mermaid
flowchart TD
    A["Klik 'Tambah transaksi'"] --> B["Form terbuka<br/>tab: Pengeluaran | Pemasukan | Transfer"]
    B --> C["Nominal, kategori, akun, tanggal, catatan"]
    C --> D{"Validasi server"}
    D -->|"Gagal"| E["Kembali ke form<br/>error per field + data terisi"]
    E --> C
    D -->|"Lolos"| F["TransactionService::createExpense()"]
    F --> G["Simpan (direction=out, source=manual)"]
    G --> H{"Anggaran kategori ini ≥ 80%?"}
    H -->|"Ya, ambang baru"| I["Buat notifikasi anggaran<br/>(dedupe per bulan)"]
    H -->|"Tidak"| J["Selesai"]
    I --> J
    J --> K["Redirect + toast sukses"]
```

Default form: tanggal = hari ini, akun = akun terakhir dipakai, kategori = kategori terakhir dipakai, tab = Pengeluaran.

Validasi yang terlihat pengguna:

| Kondisi | Pesan |
| --- | --- |
| Nominal kosong/0 | "Nominal harus lebih dari 0." |
| Tanggal > hari ini | "Tanggal tidak boleh melebihi hari ini." |
| Kategori bukan `expense` | "Pilih kategori pengeluaran." |
| Akun tidak aktif | "Akun ini sudah diarsipkan." |

### 5.2 Catat pemasukan (FR-07)

Sama seperti pengeluaran, dengan tab "Pemasukan", `direction=in`, dan kategori bertipe `income`. Tidak memicu pengecekan anggaran.

### 5.3 Transfer antar akun (FR-05)

```mermaid
flowchart TD
    A["Tab Transfer"] --> B["Pilih akun asal & tujuan"]
    B --> C{"Akun asal = tujuan?"}
    C -->|"Ya"| D["Error: 'Akun asal dan tujuan harus berbeda.'"]
    C -->|"Tidak"| E["Nominal, tanggal, catatan"]
    E --> F["TransferService::execute()"]
    F --> G["DB transaction:<br/>1 baris out + 1 baris in<br/>transfer_group_id sama"]
    G --> H["Toast 'Transfer tercatat'<br/>saldo kedua akun berubah"]
```

Aturan: tidak masuk laporan arus kas; tidak mengubah kekayaan bersih; nominal > 0.

### 5.4 Pencarian & filter (FR-09)

```mermaid
flowchart LR
    A["Halaman transaksi"] --> B["Filter: periode · tipe · akun · kategori · kata kunci · rentang nominal"]
    B --> C["Submit (GET, tersimpan di query string)"]
    C --> D{"Ada hasil?"}
    D -->|"Tidak"| E["Empty state + 'Reset filter'"]
    D -->|"Ya"| F["Tabel + subtotal hasil filter<br/>20 baris per halaman"]
```

Default filter: bulan berjalan. Filter dapat di-bookmark karena berada di URL.

---

## 6. Alur Koreksi Data

### 6.1 Edit transaksi (FR-08)

```mermaid
flowchart TD
    A["Baris tabel → Edit"] --> B{"source = manual?"}
    B -->|"Tidak"| C["Tolak: 'Transaksi ini dibuat otomatis.<br/>Ubah melalui [tagihan/pembayaran] terkait.'"]
    B -->|"Ya"| D["Form terisi data lama"]
    D --> E["Ubah & simpan"]
    E --> F["Validasi ulang → simpan"]
    F --> G["Saldo & realisasi anggaran<br/>dihitung ulang otomatis"]
    G --> H["Toast 'Perubahan disimpan'"]
```

Edit yang diperbolehkan pada transaksi hasil generate (`source = recurring_bill`): hanya catatan. Nominal, tanggal, akun, dan kategori mengikuti template.

### 6.2 Hapus transaksi

1. Klik hapus → modal konfirmasi menyebut objek: *"Hapus transaksi **Makan siang Rp45.000**? Saldo akun dan laporan akan disesuaikan."*
2. Konfirmasi → soft delete (`deleted_at`) → angka langsung berubah.
3. Toast sukses dengan aksi **"Urungkan"** (bertahan 8 detik) → restore `deleted_at = NULL`.
4. Bila transfer: menghapus satu sisi menghapus kedua baris (satu grup).

Pengecualian: transaksi hasil pembayaran hutang/piutang tidak punya "Urungkan"; penghapusan dilakukan lewat detail hutang agar status ikut dihitung ulang.

---

## 7. Alur Akun/Dompet (FR-04)

```mermaid
flowchart TD
    A["Pengaturan → Akun"] --> B{"Aksi"}
    B -->|"Tambah"| C["Nama, tipe, saldo awal, warna"]
    C --> D["Simpan → saldo awal tercatat<br/>sebagai initial_balance"]
    B -->|"Arsipkan"| E{"Punya transaksi?"}
    E -->|"Ya"| F["is_active = 0<br/>riwayat tetap tampil"]
    E -->|"Tidak"| G["Tetap diarsipkan (bukan dihapus)"]
    B -->|"Aktifkan lagi"| H["is_active = 1"]
```

Aturan: nama unik per pengguna; kartu kredit boleh bersaldo negatif; akun arsip tidak muncul di form transaksi tetapi tetap di laporan historis.

### 7.1 Penyesuaian saldo (kebutuhan turunan ERD `source = adjustment`)

Bila saldo sistem ≠ saldo nyata (uang tunai selisih), pengguna memilih **"Sesuaikan saldo"** pada detail akun → isi saldo nyata → sistem membuat **satu** transaksi penyesuaian sebesar selisih dengan catatan "Penyesuaian saldo".

Aturan (FR-22): `initial_balance` tidak diubah; arah transaksi mengikuti tanda selisih; selisih 0 tidak membuat transaksi; transaksi penyesuaian tidak dapat diedit dan dipisahkan dari arus kas riil pada laporan.

> Alur ini sudah disetujui sebagai **FR-22** di `PRD.md` dan dijadwalkan sebagai task T-66/T-67 di `TASKS.md`.

---

## 8. Alur Kategori (FR-10)

Kategori di kelola di Pengaturan → Kategori, dengan dua tab (Pengeluaran/Pemasukan).

| Aksi | Perilaku |
| --- | --- |
| Tambah utama | `parent_id = NULL`, divalidasi unik (MySQL tidak menegakkan unik untuk NULL) |
| Tambah subkategori | Maksimal 1 tingkat; `type` wajib sama dengan induk |
| Nonaktifkan | Hilang dari form transaksi; transaksi lama tetap valid |
| Hapus | Ditolak bila sudah dipakai transaksi → arahkan ke "Nonaktifkan" |

---

## 9. Alur Anggaran (FR-11, FR-12)

```mermaid
flowchart TD
    A["Halaman anggaran<br/>periode default: bulan berjalan"] --> B{"Sudah ada anggaran?"}
    B -->|"Belum"| C["Empty state: 'Salin dari bulan lalu'<br/>atau 'Atur manual'"]
    C --> D["Pilih kategori + nominal"]
    B -->|"Sudah"| E["Tabel: anggaran · terpakai · sisa · %"]
    D --> F["Simpan (unik per kategori+periode)"]
    F --> G{"Total anggaran > total pemasukan bulan ini?"}
    G -->|"Ya"| H["Peringatan (tidak memblokir)"]
    G -->|"Tidak"| I["Tersimpan"]
    E --> J["Klik 'Salin dari bulan lalu'"]
    J --> K["Salin anggaran yang belum ada<br/>ringkasan: '12 disalin, 3 dilewati'"]
```

Alert anggaran: muncul saat realisasi melewati 80% dan 100%, sekali per ambang per kategori per bulan (via `dedupe_key`).

Realisasi mencakup kategori induk **dan** subkategorinya (ERD §6.4).

---

## 10. Alur Tabungan (FR-13)

```mermaid
flowchart TD
    A["Tabungan → Tambah target"] --> B["Nama, nominal target, tenggat (opsional), akun (opsional)"]
    B --> C["Target aktif"]
    C --> D["Tambah kontribusi"]
    D --> E{"Kontribusi > sisa target?"}
    E -->|"Ya"| F["Tolak: 'Sisa target hanya RpX.'"]
    E -->|"Tidak"| G["Simpan kontribusi"]
    G --> H["Progres = SUM(kontribusi) / target"]
    H --> I{"Mencapai 100%?"}
    I -->|"Ya"| J["status = achieved, achieved_at = hari ini<br/>badge 'Tercapai'"]
    I -->|"Tidak"| C
```

Aturan: kontribusi adalah **alokasi**, bukan pengeluaran — tidak membuat transaksi dan tidak mengubah saldo akun. Menghapus kontribusi mengembalikan status target ke `active` (atau `cancelled` bila target dibatalkan).

---

## 11. Alur Hutang (FR-14, FR-15)

### 11.1 Catat hutang

```mermaid
flowchart TD
    A["Hutang/Piutang → Tambah"] --> B["Tipe: Hutang / Piutang"]
    B --> C["Nama pihak, pokok, tanggal, jatuh tempo, akun"]
    C --> D{"Centang 'Catat ke saldo akun'?"}
    D -->|"Ya, tipe hutang"| E["Buat transaksi pemasukan<br/>source = debt_principal"]
    D -->|"Ya, tipe piutang"| F["Buat transaksi pengeluaran<br/>source = debt_principal"]
    D -->|"Tidak"| G["Hanya catatan kewajiban"]
    E --> H["status = unpaid"]
    F --> H
    G --> H
```

### 11.2 Bayar sebagian / lunas

```mermaid
flowchart TD
    A["Detail hutang → 'Catat pembayaran'"] --> B["Nominal, tanggal, akun"]
    B --> C{"Nominal > sisa?"}
    C -->|"Ya"| D["Tolak: 'Sisa hutang RpX.'"]
    C -->|"Tidak"| E["DB transaction:<br/>debt_payments + transaksi + status"]
    E --> F{"Sisa = 0?"}
    F -->|"Ya"| G["status = paid · badge 'Lunas'"]
    F -->|"Tidak"| H["status = partial"]
    G --> I["Toast + riwayat pembayaran bertambah"]
    H --> I
```

### 11.3 State hutang/piutang

```mermaid
stateDiagram-v2
    [*] --> unpaid: dibuat
    unpaid --> partial: pembayaran sebagian
    partial --> partial: pembayaran berikutnya
    partial --> paid: sisa = 0
    unpaid --> paid: dibayar penuh
    paid --> partial: pembayaran dihapus
    partial --> unpaid: semua pembayaran dihapus

    note right of unpaid
        Terlambat = due_date < hari ini
        dan status != paid (dihitung, bukan disimpan)
    end note
```

Transaksi pengeluaran/pemasukan yang tertaut ikut terhapus (soft) saat pembayaran dihapus, lalu status dihitung ulang.

---

## 12. Alur Piutang (FR-16)

Sama seperti hutang dengan arah dana terbalik: uang keluar saat dipinjamkan, masuk saat dibayar. Tambahan pada daftar: **umur piutang** (hari sejak `start_date`), penanda `terlambat` bila melewati jatuh tempo, dan pengurutan default "paling lama lebih dulu".

Flow singkat: Piutang → Tambah (nama peminjam, nominal, jatuh tempo) → daftar menampilkan sisa & umur → "Terima pembayaran" → transaksi pemasukan tercatat otomatis → lunas.

---

## 13. Alur Tagihan Berulang (FR-17)

### 13.1 Membuat template

```mermaid
flowchart TD
    A["Tagihan → Tambah"] --> B["Nama, kategori, akun, frekuensi, tanggal mulai"]
    B --> C{"Frekuensi bulanan?"}
    C -->|"Ya"| D["Isi tanggal jatuh tempo (1–31)"]
    C -->|"Tidak"| E["Jadwal dari tanggal mulai"]
    D --> F["Hitung next_run_date<br/>(kemunculan pertama ≥ hari ini)"]
    E --> F
    F --> G["mode: otomatis atau hanya pengingat"]
    G --> H["status = active"]
```

Penyesuaian bulan pendek: `due_day` 29–31 pada bulan tanpa tanggal tersebut memakai hari terakhir bulan itu (disimpan pada `next_run_date`, bukan diubah di `due_day`).

### 13.2 Eksekusi otomatis

```mermaid
flowchart TD
    A["Scheduler harian 00:05"] --> B["bills:generate"]
    B --> C["Ambil tagihan active<br/>next_run_date <= hari ini"]
    C --> D{"Masih ada yang jatuh tempo?"}
    D -->|"Tidak"| Z["Selesai"]
    D -->|"Ya"| E{"auto_create = 1?"}
    E -->|"Tidak"| F["Buat notifikasi<br/>'Tagihan perlu dicatat'"]
    E -->|"Ya"| G["Buat transaksi<br/>source = recurring_bill"]
    G --> H{"Unique recurring_bill_id+date<br/>dilanggar?"}
    H -->|"Ya"| I["Lewati (sudah pernah dibuat)"]
    H -->|"Tidak"| J["Transaksi tercatat"]
    F --> K["next_run_date += 1 periode"]
    I --> K
    J --> K
    K --> D
```

**Catch-up:** bila cron sempat mati, proses berikutnya membuat semua periode yang terlewat satu per satu hingga `next_run_date > hari ini`, lalu berhenti.

### 13.3 State tagihan

```mermaid
stateDiagram-v2
    [*] --> active: dibuat
    active --> paused: dijeda
    paused --> active: dilanjutkan
    active --> stopped: dihentikan
    paused --> stopped: dihentikan
    stopped --> [*]

    note right of paused
        next_run_date dibekukan.
        Saat dilanjutkan: next_run_date
        dihitung ulang dari hari ini
        (tanpa backfill periode jeda).
    end note
```

Riwayat transaksi hasil generate tetap ada meski template dihentikan.

### 13.4 Aksi pengguna pada tagihan

| Aksi | Perilaku |
| --- | --- |
| Ubah nominal | Berlaku untuk generate berikutnya; transaksi lama tidak diubah |
| Jeda | `status = paused`, tidak ada generate sampai dilanjutkan |
| Hentikan | `status = stopped`, riwayat tetap bisa dilihat |
| Catat manual (mode pengingat) | Modal terisi nominal template → simpan → transaksi tertaut template (guard tanggal sama) |
| Hapus transaksi hasil generate | Hanya lewat detail tagihan, bukan dari daftar transaksi |

---

## 14. Alur Pengingat (FR-18)

```mermaid
flowchart TD
    A["Scheduler harian 06:00"] --> B["reminders:dispatch"]
    B --> C["Kumpulkan item:<br/>tagihan ≤ 7 hari · hutang/piutang jatuh tempo · terlambat"]
    C --> D{"dedupe_key sudah ada?"}
    D -->|"Ya"| E["Lewati"]
    D -->|"Tidak"| F["Buat notifikasi in-app"]
    F --> G["Badge jumlah di lonceng topbar"]
    G --> H["Panel 'Perlu perhatian' di dashboard"]
    H --> I["Klik → halaman detail terkait"]
```

Urutan prioritas panel "Perlu perhatian":

1. Tagihan terlambat atau jatuh tempo hari ini
2. Hutang/piutang terlambat
3. Anggaran ≥ 100%
4. Anggaran ≥ 80%
5. Tagihan dalam 7 hari ke depan

Notifikasi dibaca → `read_at` terisi → badge berkurang. "Tandai semua dibaca" tersedia.

---

## 15. Alur Dashboard & Laporan (FR-19, FR-20, FR-21)

### 15.1 Dashboard

```mermaid
flowchart TD
    A["Buka dashboard"] --> B["Periode default: bulan berjalan"]
    B --> C["Kartu: total saldo · pemasukan · pengeluaran · kas bersih"]
    C --> D["Grafik tren 6 bulan"]
    D --> E["Top 5 kategori pengeluaran"]
    E --> F["Ringkasan anggaran + progres"]
    F --> G["Panel 'Perlu perhatian'"]
    G --> H["5 transaksi terbaru"]
    H --> I{"Ada data bulan ini?"}
    I -->|"Tidak"| J["Empty state + CTA catat transaksi"]
    I -->|"Ya"| K["Aksi cepat: tambah transaksi · tambah transfer"]
```

### 15.2 Laporan

```mermaid
flowchart LR
    A["Laporan"] --> B["Pilih periode (bulan/rentang kustom)"]
    B --> C["Pilih tampilan: arus kas · per kategori · per akun · tren"]
    C --> D["Tabel + grafik + perbandingan periode sebelumnya"]
    D --> E{"Periode pembanding lengkap?"}
    E -->|"Tidak"| F["Sembunyikan perbandingan + info"]
    E -->|"Ya"| G["Tampilkan delta %"]
    D --> H["Ekspor CSV sesuai filter aktif"]
```

Aturan: angka di grafik = angka di tabel (satu query sumber); transfer dikecualikan dari arus kas; donut kategori maksimal 6 irisan + "Lainnya"; selalu ada toggle "Lihat tabel" untuk aksesibilitas.

### 15.3 Ekspor

Klik "Ekspor CSV" → sistem men-stream hasil query sesuai filter → berkas `transaksi-2026-11.csv` terunduh → throttle 5 request/menit. Tidak ada penyimpanan berkas permanen di server.

---

## 16. Alur Pengaturan

| Seksi | Isi | Perilaku |
| --- | --- | --- |
| Profil | Nama, email | Email berubah → wajib verifikasi ulang |
| Keamanan | Ganti password, daftar sesi, logout perangkat lain | Lihat §4.3 |
| Tampilan | Tema (terang/gelap/sistem), format tampilan angka | Tersimpan di preferensi pengguna |
| Akun & Kategori | CRUD arsip/nonaktif | Lihat §7 & §8 |
| Data | Ekspor CSV, unduh cadangan | Lihat §15.3 |
| Sistem | Status scheduler, versi aplikasi, status backup | Banner bila heartbeat > 2 jam |

---

## 17. Alur Error & Kondisi Tepi

| Kondisi | Yang dilihat pengguna | Perilaku sistem |
| --- | --- | --- |
| Validasi gagal | Form kembali terisi + pesan per field | HTTP 302 → back dengan `errors` |
| Akses data bukan miliknya | Halaman 404 | Query ber-scope relasi |
| Transaksi otomatis diedit langsung | 403 + alasan | Policy `TransactionPolicy` |
| Login gagal berulang | "Coba lagi dalam 15 menit" | Rate limiter |
| Session habis saat submit | Redirect login + kembali ke halaman semula | `intended` URL |
| Double submit (klik ganda) | Tombol nonaktif + label "Menyimpan…" | PRG + unique guard pada generate |
| Scheduler mati | Banner di Pengaturan + notifikasi sistem | Cache heartbeat basi |
| Tagihan jatuh tempo terlewat | Tetap dibuat saat command berjalan | Catch-up loop |
| Anggaran melebihi pemasukan | Peringatan, bukan blokir | Rule PRD §FR-11 |
| Hapus kategori/akun yang terpakai | Dialog "Nonaktifkan saja" | `is_active` |
| Data bulan kosong | Empty state + CTA | Tidak ada grafik kosong |
| Error server (500) | Halaman 500 Bahasa Indonesia + ID referensi log | Log `daily`, `APP_DEBUG=false` |
| Koneksi terputus saat submit | Pesan browser + tombol bisa dicoba lagi | Form idempoten untuk transaksi manual |

---

## 18. Perjalanan Pengguna (Journey)

### 18.1 Hari pertama

Login → dashboard kosong → catat 1 pengeluaran → lihat saldo berubah → atur 2–3 anggaran → selesai (±5 menit).

### 18.2 Minggu pertama

Catat transaksi harian (≤15 detik/transaksi) → tambah akun e-wallet → atur target tabungan → daftarkan 3 tagihan berulang.

### 18.3 Akhir bulan

Buka laporan → bandingkan pemasukan/pengeluaran → cek realisasi anggaran → salin anggaran ke bulan depan → lunasi/menagih hutang-piutang → ekspor CSV sebagai cadangan.

### 18.4 Titik gesekan yang harus dihindari

| Gesekan | Penanganan |
| --- | --- |
| Form terlalu panjang | Default cerdas + field opsional dilipat ("Catatan", "Subkategori") |
| Tidak tahu saldo berapa | Total saldo selalu di topbar dashboard |
| Lupa mencatat | Shortcut "Tambah transaksi" di topbar semua halaman |
| Ragu angka benar | Subtotal di footer tabel + detail perhitungan pada kartu statistik |
| Takut salah hapus | Konfirmasi + "Urungkan" 8 detik |

---

## 19. Matriks Alur → Komponen Teknis

| Alur | Route | Service | Tabel utama | Notifikasi |
| --- | --- | --- | --- | --- |
| Catat pengeluaran | `POST /transactions` | `TransactionService` | `transactions` | Anggaran 80/100% |
| Catat pemasukan | `POST /transactions` | `TransactionService` | `transactions` | — |
| Transfer | `POST /transfers` | `TransferService` | `transactions` ×2 | — |
| Edit/hapus transaksi | `PUT/DELETE /transactions/{id}` | `TransactionService` | `transactions` | — |
| Set anggaran | `POST /budgets` | `BudgetService` | `budgets` | — |
| Salin anggaran | `POST /budgets/copy` | `BudgetService` | `budgets` | — |
| Kontribusi tabungan | `POST /savings/{goal}/contributions` | `SavingsService` | `savings_contributions` | Target tercapai |
| Catat hutang | `POST /debts` | `DebtService` | `debts`, `transactions` | — |
| Bayar hutang | `POST /debts/{debt}/payments` | `DebtService` | `debt_payments`, `transactions`, `debts` | Lunas |
| Generate tagihan | `bills:generate` (cron) | `RecurringBillService` | `transactions`, `recurring_bills` | — |
| Pengingat | `reminders:dispatch` (cron) | `ReminderService` | `notifications` | Jatuh tempo |
| Dashboard | `GET /` | `ReportService`, `BalanceService` | agregasi | — |
| Laporan | `GET /reports` | `ReportService` | agregasi | — |
| Ekspor | `GET /reports/export` | `ReportService` | `transactions` | — |

---

## 20. Kriteria Keberhasilan Alur

| Alur | Target | Sumber |
| --- | --- | --- |
| Catat transaksi | ≤ 15 detik, ≤ 4 interaksi | PRD §1 |
| Dashboard tampil | < 2 detik | PRD §5 |
| Peringatan anggaran | Muncul pada 80% & 100% tanpa duplikasi | PRD FR-12 |
| Tagihan otomatis | 100% periode terlewat tercatat setelah catch-up | PRD FR-17 |
| Pengingat | Tidak ada duplikasi harian per item | PRD FR-18 |
| Hapus transaksi | Angka langsung konsisten di dashboard & laporan | ERD §6 |

---

## 21. Keputusan & Catatan

| # | Hal | Keputusan |
| --- | --- | --- |
| AF-01 | Penyesuaian saldo | **Disetujui** → FR-22 di `PRD.md`, task T-66/T-67 |
| AF-02 | Password awal | **Disetujui** → wajib ganti, ditandai `must_change_password`, banner tidak memblokir; task T-68 |
| AF-03 | Mode tagihan "konfirmasi dulu" untuk nominal berubah (listrik/air) | Sementara: `auto_create = 0` + pengingat; tetap di backlog B-03 |
| AF-04 | Durasi "Urungkan" hapus | 8 detik (tercatat di `DESIGN_SYSTEM.md` §7.7) |
| AF-05 | Ekspor PDF laporan | Ditunda; CSV sudah memenuhi FR-21 |
