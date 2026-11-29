# Arsitektur Sistem — Saku: Manajemen Keuangan Pribadi

| Item | Keterangan |
| --- | --- |
| Dokumen | Arsitektur aplikasi (lapisan, modul, alur data, deployment) |
| Versi | 1.0 |
| Status | Draft — menunggu review |
| Tanggal | 29 November 2026 |
| Acuan | `docs/PRD.md` v1.0 (kebutuhan) dan `docs/ERD.md` v1.0 (data) |
| Jenis arsitektur | Monolit modular, server-side rendering |

> Dokumen ini menjelaskan **bagaimana** sistem dibangun. Kebutuhan produk ada di `docs/PRD.md`, skema data di `docs/ERD.md`. Bila terjadi pertentangan, urutan acuan: PRD → ERD → dokumen ini.

---

## 1. Ringkasan & Ruang Lingkup

Saku adalah aplikasi web monolit yang dirender di server. Satu proses Laravel melayani seluruh kebutuhan: autentikasi, pencatatan transaksi, anggaran, tabungan, hutang/piutang, tagihan berulang, dan laporan. Tidak ada API publik, tidak ada klien mobile, dan tidak ada frontend SPA pada V1.

| Aspek | Keputusan |
| --- | --- |
| Gaya arsitektur | Monolit modular (bukan microservice), satu deployable unit |
| Rendering | Server-side (Blade), progressive enhancement dengan Alpine.js |
| Komunikasi klien–server | HTTP form POST/GET + redirect (PRG pattern), tanpa endpoint JSON publik |
| Sumber data | MySQL 8 tunggal, akses eksklusif lewat Eloquent |
| Proses latar | Laravel Scheduler + Artisan command untuk tagihan berulang dan pengingat |
| Skala target | 1 pengguna aktif, ±5.000–20.000 transaksi, VPS 1–2 vCPU |

**Non-goal arsitektur:** API versioning, GraphQL, event sourcing, CQRS, message broker, WebSocket, microservice, SSR JavaScript framework, offline-first sync.

---

## 2. Prinsip Arsitektur

1. **Satu sumber kebenaran angka.** Saldo, arus kas, dan realisasi anggaran selalu dihitung dari `transactions` (lihat `erd.md` §6). Tidak ada kolom saldo yang bisa basi.
2. **Controller tipis.** Controller hanya: terima request → validasi (Form Request) → panggil satu service → kembalikan response.
3. **Service hanya untuk alur yang layak.** Service dibuat ketika satu operasi menyentuh lebih dari satu tabel, butuh database transaction, atau dipakai lebih dari satu tempat. CRUD satu tabel cukup lewat Form Request + Eloquent di controller.
4. **Tidak ada abstraksi spekulatif.** Tanpa repository pattern, tanpa interface untuk setiap service, tanpa base service/DTO generik. Konvensi Laravel sudah cukup.
5. **Otorisasi berlapis.** Setiap query data pengguna selalu ter-scope ke pengguna aktif; route model binding tidak dipakai untuk data milik pengguna tanpa scope.
6. **Uang adalah integer.** Semua nominal `bigint` rupiah; tidak ada `float` di jalur perhitungan.
7. **Waktu bisnis eksplisit.** Tanggal transaksi (`date`, `DATE`) selalu dihitung pada zona `Asia/Jakarta`, bukan dari `created_at`.
8. **Progressive enhancement.** Fungsi inti (simpan transaksi, filter, navigasi) harus berjalan tanpa JavaScript.

---

## 3. Stack & Versi

| Komponen | Versi/Sumber | Fungsi |
| --- | --- | --- |
| PHP | 8.2+ (mengikuti `composer.json`) | Runtime |
| Laravel | 12.x | Framework utama |
| Laravel Breeze (Blade) | mengikuti `composer.json` | Scaffolding auth (login, reset password, profil) |
| MySQL | 8.0+ (InnoDB, utf8mb4) — produksi | Basis data |
| SQLite | bawaan PHP — development & test | Basis data lokal |
| Blade | bawaan Laravel | Template |
| Tailwind CSS | mengikuti `package.json` | Utility styling |
| Flowbite | mengikuti `package.json` | Komponen UI (plugin Tailwind) |
| Alpine.js | mengikuti `package.json` | Interaksi klien ringan |
| Vite | bawaan Laravel | Bundling asset |
| Chart.js | versi dikunci di `package.json` | Grafik dashboard & laporan |
| Pest / PHPUnit | sesuai yang terpasang saat scaffold | Test |

> **Verifikasi wajib:** daftar di atas adalah rencana. Sebelum implementasi, cocokkan dengan `composer.json` dan `package.json` yang benar-benar ada. Jangan menambah paket baru tanpa memeriksa kebutuhan (lihat `AGENTS.md` §11).

---

## 4. Diagram Komponen

```mermaid
flowchart LR
    U["Pengguna (browser)"] -->|"HTTPS"| WEB["Nginx + PHP-FPM"]

    subgraph APP["Aplikasi Laravel 12"]
        MW["Middleware<br/>auth, csrf, throttle"] --> RT["routes/web.php"]
        RT --> CT["Controller"]
        CT --> RV["Form Request<br/>(validasi)"]
        CT --> SV["Service<br/>(alur multi-tabel)"]
        SV --> MD["Eloquent Model<br/>+ query scope"]
        MD --> DB[("MySQL 8<br/>saku")]
        CT --> VW["Blade view<br/>Tailwind + Flowbite + Alpine"]
        SV --> LG["Log & Notifikasi in-app"]
    end

    WEB --> MW
    VW --> U
    CRON["cron: schedule:run (tiap menit)"] --> SCH["routes/console.php"]
    SCH --> CMD["Artisan Command<br/>bills:generate, reminders:dispatch"]
    CMD --> SV
```

---

## 5. Struktur Direktori

Mengikuti skeleton Laravel 12 (`bootstrap/app.php` sebagai pusat konfigurasi; tidak ada `app/Http/Kernel.php` atau `app/Exceptions/Handler.php`).

```text
app/
├── Console/Commands/
│   ├── GenerateRecurringBills.php
│   └── DispatchDueReminders.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                  # dari Breeze (tidak dimodifikasi tanpa alasan)
│   │   ├── DashboardController.php
│   │   ├── AccountController.php
│   │   ├── CategoryController.php
│   │   ├── TransactionController.php
│   │   ├── TransferController.php
│   │   ├── BudgetController.php
│   │   ├── SavingsGoalController.php
│   │   ├── SavingsContributionController.php
│   │   ├── DebtController.php
│   │   ├── DebtPaymentController.php
│   │   ├── RecurringBillController.php
│   │   ├── ReportController.php
│   │   ├── NotificationController.php
│   │   └── SettingsController.php
│   ├── Middleware/                # hanya jika perlu; hindari duplikasi bawaan
│   └── Requests/
│       ├── Transaction/StoreTransactionRequest.php
│       ├── Transaction/UpdateTransactionRequest.php
│       ├── Transfer/StoreTransferRequest.php
│       ├── Budget/StoreBudgetRequest.php
│       ├── Debt/StoreDebtRequest.php
│       ├── Debt/StoreDebtPaymentRequest.php
│       └── ...                    # satu request per form
├── Models/
│   ├── User.php  Account.php  Category.php  Transaction.php
│   ├── Budget.php  SavingsGoal.php  SavingsContribution.php
│   ├── Debt.php  DebtPayment.php  RecurringBill.php
│   └── Notification.php
├── Policies/
│   ├── TransactionPolicy.php
│   ├── DebtPolicy.php
│   └── RecurringBillPolicy.php
├── Providers/
│   └── AppServiceProvider.php     # rate limiter, strict mode, view composer global
├── Services/
│   ├── BalanceService.php
│   ├── TransactionService.php
│   ├── TransferService.php
│   ├── BudgetService.php
│   ├── SavingsService.php
│   ├── DebtService.php
│   ├── RecurringBillService.php
│   ├── ReminderService.php
│   └── ReportService.php
├── Support/
│   ├── Money.php                  # format & parsing rupiah
│   ├── Period.php                 # rentang bulan/tahun untuk anggaran & laporan
│   └── Frequency.php              # perhitungan next_run_date tagihan berulang
└── View/Components/               # komponen Blade berkelas (jika perlu logika tampilan)

bootstrap/app.php                  # routing, middleware alias, exception render
config/finance.php                 # ambang anggaran, hari pengingat, mata uang
database/
├── factories/  migrations/  seeders/   # seeder: akun, kategori bawaan
resources/
├── css/app.css                    # Tailwind + Flowbite
├── js/app.js                      # Alpine + helper UI
├── js/charts.js                   # Chart.js (hanya dimuat halaman laporan)
└── views/
    ├── layouts/app.blade.php      # shell: sidebar/topbar, flash, dark mode
    ├── components/                # card, stat, empty-state, money-input, badge, modal
    └── pages/
        ├── dashboard.blade.php
        ├── transactions/{index,create,edit}.blade.php
        ├── budgets/{index,create}.blade.php
        ├── savings/{index,show}.blade.php
        ├── debts/{index,show}.blade.php
        ├── bills/{index,create,edit}.blade.php
        ├── reports/index.blade.php
        ├── settings/show.blade.php
        └── notifications/index.blade.php
routes/
├── web.php                        # seluruh route aplikasi
└── console.php                    # definisi jadwal (Schedule facade)
tests/
├── Feature/                       # alur HTTP per modul
└── Unit/                          # Money, Period, Frequency, perhitungan service
```

**Aturan struktur:**
- Tidak membuat folder `Repositories/`, `DTO/`, `Interfaces/`, atau `Actions/` pada V1.
- Tidak membuat `routes/api.php` — tidak ada konsumen API.
- View tidak boleh memanggil service/query; data disiapkan controller atau view composer yang eksplisit.

---

## 6. Lapisan & Tanggung Jawab

| Lapisan | Tanggung jawab | Dilarang |
| --- | --- | --- |
| Route (`routes/web.php`) | Pemetaan URL → controller, penamaan route, middleware | Logika bisnis, query |
| Middleware | `auth`, `verified`, `throttle` | Query domain |
| Form Request | Validasi + normalisasi input (trim, nominal, tanggal), pesan error Bahasa Indonesia | Menyimpan data, memanggil service |
| Controller | Orkestrasi 1 aksi: validasi → service → redirect/view | Query kompleks, perhitungan saldo, `DB::transaction` |
| Policy | Keputusan boleh/tidak untuk aksi yang bergantung status (mis. transaksi hasil generate tidak boleh diedit) | Query daftar |
| Service | Alur multi-tabel, invariant bisnis, database transaction, agregasi lintas modul | Render HTML, akses `request()` |
| Model | Relasi, cast, scope (`forUser`, `inPeriod`, `expense`), accessor ringan | Query lintas domain, HTTP, format tampilan |
| Support (`Money`, `Period`, `Frequency`) | Perhitungan murni tanpa I/O | Menyentuh database |
| Blade | Presentasi, perulangan, komponen | Query Eloquent, `DB::`, perhitungan saldo, `Auth::user()` berulang |

### Arah dependensi yang diizinkan

```text
Route → Controller → Service → Model → (MySQL)
                    ↘ Support
Controller → Blade
Command → Service
```

- Service **boleh** memanggil service lain, hanya satu arah dan tanpa siklus.
- Model **tidak boleh** memanggil service.
- Blade **tidak boleh** memanggil service/model statis.

---

## 7. Pembagian Modul

| Modul | Controller | Service | Model | FR terkait |
| --- | --- | --- | --- | --- |
| Autentikasi & Sesi | Breeze + `SettingsController` | — | `User` | FR-01…FR-03 |
| Akun/Dompet | `AccountController` | `BalanceService`, `TransactionService` (penyesuaian) | `Account` | FR-04, FR-22 |
| Kategori | `CategoryController` | — (CRUD sederhana) | `Category` | FR-10 |
| Transaksi | `TransactionController` | `TransactionService` | `Transaction` | FR-06…FR-09 |
| Transfer | `TransferController` | `TransferService` | `Transaction` | FR-05 |
| Anggaran | `BudgetController` | `BudgetService` | `Budget` | FR-11, FR-12 |
| Tabungan | `SavingsGoalController`, `SavingsContributionController` | `SavingsService` | `SavingsGoal`, `SavingsContribution` | FR-13 |
| Hutang/Piutang | `DebtController`, `DebtPaymentController` | `DebtService` | `Debt`, `DebtPayment` | FR-14…FR-16 |
| Tagihan berulang | `RecurringBillController` | `RecurringBillService` | `RecurringBill` | FR-17 |
| Pengingat | — (command + widget) | `ReminderService` | `Notification` | FR-18 |
| Dashboard & laporan | `DashboardController`, `ReportController` | `ReportService`, `BalanceService` | agregasi `Transaction` | FR-19, FR-20 |
| Ekspor | `ReportController@export` | `ReportService` | `Transaction` | FR-21 |

Batas modul dijaga pada tingkat service: modul lain memanggil service, bukan menulis langsung ke tabel milik modul tersebut (contoh: pembayaran hutang tidak boleh menyisipkan `transactions` manual — wajib lewat `DebtService`).

---

## 8. Alur Request

### 8.1 Contoh: catat pengeluaran (FR-06)

```mermaid
sequenceDiagram
    autonumber
    actor P as Pengguna
    participant C as TransactionController
    participant R as StoreTransactionRequest
    participant S as TransactionService
    participant M as Transaction (Eloquent)
    participant D as MySQL

    P->>C: POST /transactions (type=expense)
    C->>R: authorize + rules
    alt validasi gagal
        R-->>C: errors
        C-->>P: redirect back + pesan (old input)
    else valid
        C->>S: createExpense($user, $data)
        S->>D: BEGIN
        S->>M: insert (direction=out, source=manual)
        S->>S: cek ambang anggaran (BudgetService)
        S->>D: COMMIT
        S-->>C: Transaction
        C-->>P: redirect /transactions + flash sukses
    end
```

### 8.2 Contoh: transfer antar akun (FR-05)

```mermaid
sequenceDiagram
    autonumber
    actor P as Pengguna
    participant C as TransferController
    participant S as TransferService
    participant D as MySQL

    P->>C: POST /transfers (from, to, amount, date)
    C->>S: execute($user, ['from_account_id','to_account_id','amount','date'])
    S->>S: pastikan from != to (milik user)
    S->>D: BEGIN
    S->>D: INSERT transaksi (out, transfer_group_id=U1)
    S->>D: INSERT transaksi (in,  transfer_group_id=U1)
    S->>D: COMMIT
    S-->>C: transfer_group_id
    C-->>P: redirect + flash "Transfer tercatat"
```

**Pola respons:** semua aksi mutasi memakai Post/Redirect/Get dengan flash message. Validasi gagal → `redirect()->back()->withErrors()->withInput()`. Tidak ada respons JSON pada V1.

---

## 9. Konsistensi Data & Perhitungan

### 9.1 Saldo (read model)

`BalanceService` menyediakan satu-satunya jalur perhitungan saldo:

```php
// ringkas
saldo = accounts.initial_balance
      + SUM(amount WHERE direction = 'in')
      - SUM(amount WHERE direction = 'out');  // deleted_at IS NULL
```

- Dihitung dengan satu query agregasi `groupBy('account_id')` untuk seluruh akun sekaligus (bukan per akun di dalam loop).
- Tidak ada cache persisten untuk saldo V1. Bila nanti dibutuhkan, cache harus di-invalidate pada setiap mutasi transaksi — bukan pada TTL.
- Dashboard memakai hasil agregasi yang sama dengan halaman akun agar tidak ada selisih angka.

### 9.2 Operation yang wajib atomik

| Operasi | Implementasi |
| --- | --- |
| Transfer | `TransferService` — 2 baris `transactions` dalam satu `DB::transaction` |
| Pembayaran hutang/piutang | `DebtService::recordPayment()` — `debt_payments` + `transactions` + status |
| Pokok hutang ke saldo | `DebtService::store()` — `debts` + `transactions` |
| Generate tagihan | `RecurringBillService::generate()` — `transactions` + `next_run_date` |
| Hapus pembayaran | `DebtService::deletePayment()` — soft delete transaksi + hitung status |

Aturan: `DB::transaction` hanya di service, tidak di controller dan tidak di command.

### 9.3 Idempotensi tagihan berulang

- Guard utama: unique index `(recurring_bill_id, date)` pada `transactions`.
- `RecurringBillService::generateDue()` memproses daftar `status = active AND next_run_date <= today` dengan `chunkById`, menerapkan catch-up satu per satu sampai `next_run_date > today`.
- Bila insert melanggar unique index, anggap sudah pernah dibuat → lanjutkan (tidak melempar error ke pengguna).
- Command dijalankan `withoutOverlapping()` agar dua eksekusi tidak berjalan bersamaan.

---

## 10. Otorisasi & Keamanan Arsitektural

| Kebutuhan | Implementasi |
| --- | --- |
| Autentikasi | Middleware `auth` pada seluruh route aplikasi; hanya route auth Breeze yang publik |
| Pemisahan data pengguna | Semua model finansial memiliki scope `forUser($user)`; controller mengambil data via relasi `$user->transactions()` |
| IDOR | Route model binding untuk entitas milik pengguna **tidak** dipakai langsung; gunakan relasi ber-scope sehingga ID asing → 404 |
| Aksi bergantung status | `TransactionPolicy`, `DebtPolicy`, `RecurringBillPolicy` (contoh: tolak edit transaksi `source != manual`) |
| Mass assignment | `$fillable` eksplisit; `user_id`, `direction`, `source` **tidak** fillable — diisi service |
| CSRF | Bawaan Laravel pada seluruh form |
| Rate limit login | `RateLimiter::for('login')` di `AppServiceProvider`: 5 percobaan / 15 menit per email+IP |
| Throttle ekspor | `throttle:5,1` pada route ekspor |
| Header keamanan | Nginx: HSTS, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, CSP dasar |
| Session | Cookie `HttpOnly`, `Secure` (produksi), `SameSite=Lax`; lifetime 120 menit |
| Secret | Hanya di `.env`; tidak ada kredensial di kode/repo |

Detail aturan bisnis keamanan tetap mengacu ke `prd.md` §5.

---

## 11. Penjadwalan & Proses Latar

Jadwal didefinisikan di `routes/console.php` (Laravel 12), bukan di `app/Console/Kernel.php` (tidak ada lagi).

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('bills:generate')->dailyAt('00:05')->timezone('Asia/Jakarta')->withoutOverlapping();
Schedule::command('reminders:dispatch')->dailyAt('06:00')->timezone('Asia/Jakarta')->withoutOverlapping();
```

| Command | Service | Tugas |
| --- | --- | --- |
| `bills:generate` | `RecurringBillService` | Membuat transaksi untuk tagihan jatuh tempo (termasuk catch-up), memperbarui `next_run_date` |
| `reminders:dispatch` | `ReminderService` | Membuat notifikasi in-app untuk tagihan/hutang/piutang yang jatuh tempo (dedupe via `dedupe_key`) |

**Ketentuan:**
- Cron server: `* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1`.
- Setiap eksekusi menulis heartbeat ke cache (`scheduler:last_run`); `SettingsController` menampilkan peringatan bila heartbeat > 2 jam.
- Queue tetap `sync` pada V1 karena semua proses cepat. `QUEUE_CONNECTION=database` disiapkan untuk email/ekspor besar bila diperlukan nanti.
- Kegagalan command dicatat ke log + tabel `failed_jobs` bila memakai queue; command tidak boleh menelan exception tanpa jejak.

---

## 12. Arsitektur Frontend

### 12.1 Lapisan tampilan

```text
layouts/app.blade.php                (shell: sidebar, topbar, flash, dark mode)
  └── pages/*.blade.php              (satu file per halaman)
        └── components/*.blade.php   (card, stat-tile, money-input, category-picker,
                                      empty-state, progress-bar, badge, modal, confirm-dialog)
```

- Navigasi utama: Dashboard · Transaksi · Anggaran · Tabungan · Hutang/Piutang · Tagihan · Laporan · Pengaturan.
- Semua halaman memakai `x-app-layout` dan komponen; tidak ada markup duplikat sidebar/topbar.
- Format uang dan tanggal lewat `App\Support\Money` dan helper yang sudah ada — bukan `number_format` yang ditulis ulang di tiap view.

### 12.2 Alpine.js

Dipakai hanya untuk state klien yang tidak menyentuh aturan bisnis:

| Kebutuhan | Pola |
| --- | --- |
| Modal konfirmasi hapus | `x-data="{ open: false }"` + `x-show` + `x-transition` |
| Input rupiah berformat | `x-mask`-like handler, mengisi hidden input `amount` (integer) |
| Pilih kategori bertingkat | `x-data` berisi daftar kategori dari `@json`, filter subkategori berdasarkan induk |
| Toggle tema | `dark` pada `<html>`, disimpan di `localStorage` |
| Tab laporan | `x-data="{ tab: 'cashflow' }"` |

Aturan: jika JavaScript mati, form tetap dapat dikirim (input nominal mentah tetap ada), backend tetap memvalidasi semuanya.

### 12.3 Aset & performa frontend

- `resources/js/app.js` memuat Alpine dan helper UI; dimuat di semua halaman.
- `resources/js/charts.js` (Chart.js) hanya di-`@vite` pada halaman dashboard/laporan.
- Data grafik dikirim sebagai JSON dari controller (`@json($chartData)`), bukan dihitung di browser.
- Build produksi: `npm run build`; asset di-hash Vite sehingga aman di-cache lama.
- Dark mode memakai strategi `class` pada Tailwind (bukan `media`) agar bisa diubah manual.

---

## 13. Konfigurasi Aplikasi

| Konfigurasi | Nilai | Lokasi |
| --- | --- | --- |
| `app.timezone` | `Asia/Jakarta` | `config/app.php` / `.env` |
| `app.locale` + `fallback_locale` | `id` | `config/app.php` |
| Mata uang | IDR, tanpa desimal, prefix `Rp` | `config/finance.php` |
| Ambang peringatan anggaran | `[80, 100]` | `config/finance.php` |
| Hari pengingat jatuh tempo | `[3, 1, 0]` + panel perhatian 7 hari | `config/finance.php` |
| Session lifetime | 120 menit | `config/session.php` |
| Rate limit login | 5 / 15 menit | `AppServiceProvider` |
| Storage | `local` privat (ekspor sementara) | `config/filesystems.php` |
| Mail | SMTP (reset password) | `.env` |

Nilai bisnis yang dapat berubah **tidak** ditulis sebagai angka ajaib di controller/view — selalu lewat `config('finance.*')`.

---

## 14. Observabilitas

| Kebutuhan | Implementasi |
| --- | --- |
| Log aplikasi | Channel `daily`, retensi 14 hari |
| Log query lambat | `DB::listen` di `AppServiceProvider` (non-produksi) atau `log` driver |
| Kesehatan aplikasi | Endpoint `/up` (bawaan Laravel) |
| Status scheduler | Cache heartbeat + indikator di halaman Pengaturan |
| Error produksi | `APP_DEBUG=false`; halaman error kustom 404/403/500 berbahasa Indonesia |
| Backup | `mysqldump` harian via cron, retensi 14 hari, tersimpan di luar web root |

---

## 15. Strategi Performa

| Area | Ketentuan |
| --- | --- |
| N+1 | `Model::preventLazyLoading(! app()->isProduction())` di `AppServiceProvider` |
| Eager loading | Relasi yang dirender di daftar selalu `with()` (`account`, `category`) |
| Pagination | 20 baris default; laporan tidak memuat seluruh dataset ke memori |
| Agregasi | Dihitung di database (`SUM`, `GROUP BY`, `DATE_FORMAT`), bukan di koleksi PHP |
| Index | Mengikuti `erd.md` §7 — semua query difilter `user_id` lebih dulu |
| Query per halaman | Target ≤ 8 query untuk daftar, ≤ 12 untuk dashboard/laporan |
| Asset | Vite build + `Cache-Control` immutable untuk file ber-hash |
| PHP | OPcache aktif; `php artisan config:cache route:cache view:cache` saat deploy |
| Ambang | Halaman < 2 detik; query p95 < 300 ms (target `prd.md` §5) |

Catatan portabilitas (keputusan 29 Nov 2026): development & test memakai SQLite, produksi MySQL 8. Karena itu agregasi periode **wajib** memakai rentang `whereBetween` pada `date` (lewat `App\Support\Period`), bukan `DATE_FORMAT`. Fitur khusus MySQL (mis. `CHECK`) hanya ditambahkan pada migration bila driver MySQL, sementara aturan bisnis tetap divalidasi di Form Request/service agar test SQLite bermakna.

---

## 16. Strategi Pengujian

| Level | Cakupan | Alat |
| --- | --- | --- |
| Unit | `Money`, `Period`, `Frequency`, rumus saldo/anggaran (fungsi murni) | Pest/PHPUnit |
| Feature | Auth, CRUD transaksi, transfer, pembayaran hutang, generate tagihan, filter, laporan | HTTP test + `RefreshDatabase` |
| Authorization | Akses data pengguna lain → 404; edit transaksi hasil generate → 403 | Feature test |
| Validasi | Nominal ≤ 0, tanggal masa depan, akun bukan milik user, transfer ke akun yang sama | Feature test |
| Regresi angka | Saldo setelah edit/hapus/soft delete, transfer tidak mengubah kekayaan bersih, realisasi anggaran termasuk subkategori | Feature test dengan data seed |
| UI manual | Responsif 360/768/1280 px, dark mode, navigasi keyboard, empty/error state | Checklist manual (`prd.md` NFR) |

Ketentuan:
- Development & test berjalan pada SQLite (keputusan 29 Nov 2026) agar cepat dan tanpa dependensi server. Perilaku khusus MySQL (`CHECK`, collation, `DATE_FORMAT`) tidak boleh diandalkan di test; validasi bisnis wajib berada di Form Request/service. Sebelum rilis, jalankan smoke test pada MySQL 8 produksi (T-61/T-63).
- Factory tersedia untuk semua model; seeder hanya untuk data demo/awal (akun & kategori bawaan).
- Tidak ada test yang bergantung pada waktu nyata — gunakan `travelTo()`/`freezeTime()`.
- Framework test mengikuti yang terpasang di `composer.json` (Pest bila ada, jika tidak PHPUnit).

---

## 17. Deployment & Operasi

```text
[Git repo] → [VPS: Nginx + PHP-FPM 8.2 + MySQL 8]
                 ├── /var/www/saku (kode, web root = public/)
                 ├── cron: schedule:run tiap menit
                 ├── storage/app (privat) untuk ekspor
                 └── backup harian ke /var/backups/saku (di luar web root)
```

| Tahap | Perintah |
| --- | --- |
| Build | `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` |
| Migrasi | `php artisan migrate --force` (migration aditif, lihat `AGENTS.md` §10) |
| Cache | `php artisan optimize` |
| Reload | `php artisan queue:restart` (bila queue aktif), reload PHP-FPM |
| Rollback | Deploy ulang rilis sebelumnya + `migrate:rollback --step=1` hanya bila aman |

**Larangan:** `migrate:fresh`, `db:wipe`, atau drop tabel pada database berisi data tanpa persetujuan eksplisit pemilik.

---

## 18. Keputusan Arsitektur (ADR Ringkas)

| # | Keputusan | Alternatif yang ditolak | Alasan |
| --- | --- | --- | --- |
| A-01 | Monolit Laravel + Blade | SPA (React/Vue) + API | Satu pengguna, CRUD form-heavy, tim kecil; SPA menambah kompleksitas tanpa manfaat |
| A-02 | Tanpa repository pattern | Repository + interface | Eloquent sudah menjadi abstraksi data; repository menambah lapisan tanpa nilai |
| A-03 | Service hanya untuk alur multi-tabel | Service untuk semua CRUD | Menghindari kelas boilerplate tanpa logika |
| A-04 | Saldo dihitung on-the-fly | Tabel/kolom saldo | Menghilangkan risiko saldo basi (lihat `erd.md` D-01) |
| A-05 | Agregasi di database | Agregasi di koleksi PHP | Data tumbuh; agregasi SQL lebih hemat memori dan waktu |
| A-06 | Transfer sebagai 2 baris ledger | 1 baris dengan `to_account_id` | Saldo per akun dihitung seragam; audit lebih jelas |
| A-07 | Scheduler + command, tanpa queue worker | Semua lewat queue | Volume harian kecil; queue menambah komponen operasional |
| A-08 | Alpine.js, bukan Livewire/Inertia | Livewire/Inertia | Stack sudah ditetapkan di `AGENTS.md`; interaksi yang dibutuhkan ringan |
| A-09 | Chart.js dimuat per halaman | Library grafik global | Mengurangi JS di halaman yang tidak butuh grafik |
| A-10 | Test pada SQLite, produksi MySQL | Test langsung di MySQL | Keputusan 29 Nov 2026: development ringan tanpa server DB; paritas MySQL diverifikasi lewat smoke test sebelum rilis |

---

## 19. Risiko Teknis

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Perhitungan saldo melambat saat data besar | Dashboard lambat | Index `(account_id, date)`, agregasi tunggal, arsip transaksi lama (> 3 tahun) bila perlu |
| Scheduler tidak berjalan (cron mati) | Tagihan tidak tercatat | Heartbeat + indikator di Pengaturan + catch-up saat command berjalan lagi |
| Timezone tidak konsisten | Transaksi masuk periode salah | `app.timezone = Asia/Jakarta`, `date` eksplisit dari input, test dengan `travelTo` |
| Duplikasi transaksi tagihan | Saldo salah | Unique index `(recurring_bill_id, date)` + `withoutOverlapping()` |
| Akses data lintas pengguna | Kebocoran data pribadi | Scope relasi + policy + test otorisasi wajib |
| Perubahan skema saat data sudah ada | Kehilangan data | Migration aditif; kolom baru nullable/default; backup sebelum deploy |

---

## 20. Peta Dokumen

| Dokumen | Isi | Status |
| --- | --- | --- |
| `docs/PRD.md` | Kebutuhan produk, FR, NFR, cakupan | Ada |
| `docs/ERD.md` | Skema tabel, relasi, index, aturan turunan | Ada |
| `docs/ARCHITECTURE.md` | Dokumen ini | Ada |
| `docs/DESIGN_SYSTEM.md` | Token warna, tipografi, komponen UI | Ada |
| `docs/APPLICATION_FLOW.md` | Alur aplikasi dan perjalanan pengguna | Ada |
| `TASKS.md` | Daftar task, dependensi, dan progres | Ada |

Catatan: proyek ini tidak memiliki API publik, sehingga dokumen kontrak API tidak diperlukan. Bila di masa depan dibutuhkan konsumen eksternal, endpoint JSON dibuat terpisah dan didokumentasikan saat itu.
