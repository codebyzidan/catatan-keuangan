# TASKS — Saku: Manajemen Keuangan Pribadi

| Item | Keterangan |
| --- | --- |
| Dokumen | Daftar task implementasi & progres |
| Versi | 1.0 |
| Tanggal dibuat | 29 November 2026 |
| Acuan | `docs/PRD.md`, `docs/ERD.md`, `docs/ARCHITECTURE.md`, `docs/DESIGN_SYSTEM.md`, `docs/APPLICATION_FLOW.md` |
| Total task | 69 task + 5 backlog |
| Status proyek | M4 selesai (hutang, piutang, tagihan berulang); modul tabungan & pengingat M5 belum ada |

> Urutan pengerjaan mengikuti fase rilis di `docs/PRD.md` §Lampiran. Task **hanya** dikerjakan bila dependensinya sudah `Done`. Jangan mengerjakan task lintas milestone sebelum milestone sebelumnya stabil.

---

## 1. Cara Pakai Dokumen Ini

- **Status:** `Todo` → `In Progress` → `Done`. Gunakan `Blocked` bila menunggu keputusan.
- **Satu task = satu unit kerja yang bisa diuji.** Jangan menggabungkan dua task dalam satu perubahan.
- Perbarui kolom `Status` di tabel milestone **dan** catat di §11 Log Progres saat mulai/selesai.
- Kolom `Dep` berisi ID task yang wajib selesai lebih dulu.
- Estimasi dalam jam kerja efektif; bersifat perkiraan, bukan komitmen.

### Definisi Selesai (berlaku untuk semua task)

1. Kode mengikuti konvensi `AGENTS.md` §4–§8 dan arsitektur di `docs/ARCHITECTURE.md`.
2. Validasi di server (Form Request) + otorisasi (scope/policy) tersedia.
3. Test relevan ditulis dan **lulus** (dijalankan, bukan diasumsikan).
4. Tidak ada error di log, tidak ada N+1 baru pada halaman yang disentuh.
5. UI mengikuti `docs/DESIGN_SYSTEM.md` (light & dark mode, responsif 360px).
6. Status task diperbarui + catatan singkat bila ada keputusan teknis.

### Legenda prioritas

| Kode | Arti |
| --- | --- |
| **H** | High — menghambat milestone lain atau fitur inti |
| **M** | Mid — penting tetapi bisa menyusul dalam milestone yang sama |
| **L** | Low — penyempurnaan |

---

## 2. Ringkasan Progres

| Milestone | Fokus | Jumlah | Done |
| --- | --- | --- | --- |
| M0 | Persiapan proyek & fondasi UI | 11 | 11 |
| M1 | Autentikasi, akun, kategori | 9 | 9 |
| M2 | Transaksi & ledger | 11 | 11 |
| M3 | Anggaran, dashboard, laporan | 8 | 8 |
| M4 | Hutang, piutang, tagihan berulang | 9 | 9 |
| M5 | Tabungan, pengingat, ekspor | 7 | 0 |
| M6 | Kualitas & non-fungsional | 10 | 0 |
| M7 | Rilis & dokumentasi | 4 | 0 |
| **Total** | | **69** | **48** |

---

## 3. M0 — Persiapan Proyek & Fondasi UI

Tujuan: aplikasi bisa dijalankan, tampilan dasar mengikuti design system, dan fondasi pengujian siap.

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-01 | Scaffold Laravel 12 | `composer create-project`, set `app.timezone=Asia/Jakarta`, `locale=id`, siapkan `.env.example` tanpa secret. File: `composer.json`, `config/app.php`, `.env.example` | H | — | 2 | Done |
| T-02 | Konfigurasi frontend | Tailwind + Flowbite + Alpine + Vite; verifikasi versi dari `package.json`; `npm run build` berhasil. File: `package.json`, `vite.config.js`, `resources/css/app.css`, `resources/js/app.js` | H | T-01 | 3 | Done |
| T-03 | Database & migrasi dasar | Development memakai SQLite (`database/database.sqlite`), production MySQL 8 didokumentasikan di `.env.example`; jalankan migrasi bawaan (users, sessions, cache, jobs); koneksi test SQLite `:memory:` terpisah. File: `.env`, `.env.example`, `config/database.php`, `phpunit.xml` | H | T-01 | 2 | Done |
| T-04 | Pasang Breeze (Blade) | Scaffolding auth; selaraskan halaman login/reset dengan token desain; hapus registrasi publik (single owner). File: `routes/auth.php`, `resources/views/auth/*` | H | T-02, T-03 | 3 | Done |
| T-05 | Token desain di Tailwind | Daftarkan palet navy/netral/semantik + `darkMode: 'class'` sesuai `DESIGN_SYSTEM.md` §13. File: `tailwind.config.js` atau `resources/css/app.css` | H | T-02 | 3 | Done |
| T-06 | Layout aplikasi | Sidebar 240px, topbar 64px, flash message, lonceng notifikasi, toggle tema, skip link. File: `resources/views/layouts/app.blade.php`, `components/layout/*` | H | T-05 | 5 | Done |
| T-07 | Pustaka komponen UI dasar | Button (5 varian), input, select, badge, card, stat tile, modal, toast, empty state, pagination. File: `resources/views/components/ui/*` | H | T-05 | 8 | Done |
| T-08 | Value object & helper | `Money` (format/parse rupiah), `Period` (rentang bulan), `Frequency` (next run date) + unit test. File: `app/Support/*`, `tests/Unit/*` | H | T-01 | 4 | Done |
| T-09 | Konfigurasi bisnis & provider | `config/finance.php` (mata uang, ambang 80/100, hari pengingat), rate limiter login, `preventLazyLoading`. File: `config/finance.php`, `app/Providers/AppServiceProvider.php` | H | T-01 | 2 | Done |
| T-10 | Fondasi testing | Test memakai SQLite `:memory:` (dev); factory User + helper `createOwner`/`freezeAt`; smoke test timezone, locale, koneksi, config; factory Account/Category menyusul bersama modelnya di T-15/T-17; paritas MySQL diuji saat smoke test rilis. File: `tests/TestCase.php`, `tests/Feature/FoundationTest.php` | H | T-03 | 3 | Done |
| T-69 | Sidebar collapsible (rail 72px) | Toggle expand ⇄ collapse, default collapse di 1024–1279px, tooltip + `sr-only` label, persist `localStorage`, `aria-expanded`. File: `layouts/app.blade.php`, `components/layout/sidebar.blade.php`, `resources/js/app.js` | M | T-06 | 4 | Done |

**Kriteria keluar M0:** login berfungsi, layout + komponen tampil di light/dark mode, `php artisan test` hijau, `npm run build` sukses.

---

## 4. M1 — Autentikasi, Akun, dan Kategori

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-11 | Model User & kolom login | Migrasi aditif `last_login_at`, relasi ke seluruh entitas finansial, scope kepemilikan. File: `database/migrations/*_add_last_login_to_users.php`, `app/Models/User.php` | H | T-03 | 2 | Done |
| T-12 | Command pemilik + seeder | `app:create-owner` (interaktif, password di-hash) + seeder akun "Tunai" & kategori bawaan sesuai `APPLICATION_FLOW.md` §3.1. File: `app/Console/Commands/CreateOwner.php`, `database/seeders/*` | H | T-11 | 4 | Done |
| T-13 | Hardening autentikasi | Rate limit 5/15 menit, session 120 menit, ganti password + invalidasi sesi lain, daftar sesi, banner password awal. File: `app/Http/Controllers/SettingsController.php`, `app/Http/Requests/*`, `config/session.php` | H | T-11 | 5 | Done |
| T-14 | Tabel & model akun | Migrasi `accounts` (unique nama per user, `initial_balance` signed), model + relasi + scope. File: `database/migrations/*_create_accounts_table.php`, `app/Models/Account.php` | H | T-11 | 3 | Done |
| T-15 | CRUD akun/dompet | Daftar, form tambah/ubah, arsip & aktifkan (tanpa hard delete), validasi nama unik. File: `AccountController.php`, `Requests/Account/*`, `views/pages/settings/accounts*` | H | T-14, T-07 | 6 | Done |
| T-16 | Tabel & model kategori | Migrasi `categories` (self-reference, `type`, `is_active`), model + relasi induk/anak. File: `database/migrations/*_create_categories_table.php`, `app/Models/Category.php` | H | T-11 | 3 | Done |
| T-17 | CRUD kategori | Tab pemasukan/pengeluaran, subkategori maks. 2 level, nonaktifkan, validasi unik root di Form Request (MySQL menganggap NULL berbeda). File: `CategoryController.php`, `Requests/Category/*`, `views/pages/settings/categories*` | H | T-16, T-07 | 6 | Done |
| T-18 | Test auth & master data | Feature test login/rate limit/ganti password, CRUD akun & kategori, akses data pengguna lain → 404. File: `tests/Feature/Auth/*`, `tests/Feature/AccountTest.php`, `tests/Feature/CategoryTest.php` | H | T-13, T-15, T-17 | 6 | Done |
| T-68 | Kewajiban ganti password awal | Kolom `must_change_password`, banner di dashboard & Pengaturan (tidak memblokir), reset flag setelah password diganti, test. File: `database/migrations/*_add_must_change_password_to_users.php`, `CreateOwner.php`, `views/layouts/app.blade.php` | M | T-13 | 3 | Done |

**Kriteria keluar M1:** pemilik bisa login, mengelola akun & kategori, dan seluruh test otorisasi lulus.

---

## 5. M2 — Transaksi & Ledger

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-19 | Tabel `transactions` | Kolom sesuai `ERD.md` §4.4: `type`, `direction`, `amount`, `date`, `transfer_group_id`, `recurring_bill_id`, `source`, `deleted_at`; seluruh index + `CHECK (amount > 0)` + unique `(recurring_bill_id, date)`. File: `database/migrations/*_create_transactions_table.php` | H | T-14, T-16 | 4 | Done |
| T-20 | Model Transaction | Relasi (account, category, recurringBill), cast tanggal, soft delete, scope `forUser/inPeriod/income/expense`, accessor tampilan. File: `app/Models/Transaction.php` | H | T-19 | 3 | Done |
| T-21 | BalanceService | Saldo per akun (satu query agregasi `groupBy`) + kekayaan bersih; test dengan data campuran (income, expense, transfer, soft delete). File: `app/Services/BalanceService.php`, `tests/Feature/BalanceTest.php` | H | T-20 | 4 | Done |
| T-22 | Simpan pemasukan/pengeluaran | Form Request + `TransactionService::createIncome/createExpense` (isi `direction` & `source` di service, bukan mass assignment), policy. File: `Requests/Transaction/StoreTransactionRequest.php`, `app/Services/TransactionService.php`, `TransactionController@store` | H | T-21 | 5 | Done |
| T-23 | Daftar transaksi + filter | Filter periode/tipe/akun/kategori/kata kunci/nominal via query string, pagination 20, subtotal footer, empty state "reset filter". File: `TransactionController@index`, `views/pages/transactions/index.blade.php` | H | T-22 | 6 | Done |
| T-24 | Form transaksi | Tab pengeluaran/pemasukan, komponen `money-input`, date picker (maks. hari ini), default cerdas (akun & kategori terakhir), panel dampak saldo/anggaran. File: `views/pages/transactions/{create,edit}.blade.php`, `components/ui/money-input.blade.php` | H | T-22, T-07 | 6 | Done |
| T-25 | Edit & hapus transaksi | Blokir `source != manual` (policy), soft delete, modal konfirmasi menyebut objek, toast "Urungkan" 8 detik. File: `TransactionService.php`, `TransactionPolicy.php`, `views/pages/transactions/*` | H | T-24 | 6 | Done |
| T-26 | Transfer antar akun | `TransferService::execute` (2 baris + `transfer_group_id` dalam satu `DB::transaction`), form, hapus per grup, validasi akun berbeda. File: `app/Services/TransferService.php`, `TransferController.php`, `views/pages/transactions/transfer.blade.php` | H | T-21 | 5 | Done |
| T-27 | Test ledger | Saldo setelah create/edit/hapus, transfer tidak mengubah kekayaan bersih, hapus satu sisi menghapus pasangan, akses silang 404, validasi nominal/tanggal. File: `tests/Feature/TransactionTest.php`, `tests/Feature/TransferTest.php` | H | T-25, T-26 | 7 | Done |
| T-66 | Service penyesuaian saldo (FR-22) | `TransactionService::adjustBalance()`: hitung selisih terhadap saldo sistem, buat satu transaksi `source = adjustment` (income/expense sesuai tanda), tolak selisih 0, `initial_balance` tidak diubah, atomik. File: `app/Services/TransactionService.php`, `Requests/Account/AdjustBalanceRequest.php`, `routes/web.php` | M | T-21, T-26 | 4 | Done |
| T-67 | UI penyesuaian saldo | Aksi "Sesuaikan saldo" pada akun, input saldo nyata + pratinjau selisih, label "Penyesuaian" di riwayat, transaksi tidak bisa diedit, test. File: `AccountController.php`, `views/pages/settings/accounts*`, `TransactionPolicy.php` | M | T-66, T-25 | 3 | Done |

**Kriteria keluar M2:** seluruh pergerakan uang tercatat dan saldo akurat; transfer tidak pernah memengaruhi arus kas.

---

## 6. M3 — Anggaran, Dashboard, dan Laporan

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-28 | Tabel & model anggaran | Migrasi `budgets` + unique `(user_id, category_id, period)`; model + relasi. File: `database/migrations/*_create_budgets_table.php`, `app/Models/Budget.php` | H | T-17 | 3 | Done |
| T-29 | BudgetService | Realisasi termasuk subkategori (`ERD.md` §6.4), sisa & persentase, salin dari periode sebelumnya (lewati yang sudah ada). File: `app/Services/BudgetService.php`, `tests/Unit/BudgetServiceTest.php` | H | T-28, T-21 | 5 | Done |
| T-30 | Halaman anggaran | Tabel progres (anggaran/terpakai/sisa/%), modal set nominal, tombol "Salin dari bulan lalu" + ringkasan hasil, peringatan bila total > pemasukan. File: `BudgetController.php`, `Requests/Budget/*`, `views/pages/budgets/index.blade.php` | H | T-29 | 6 | Done |
| T-31 | Notifikasi in-app & alert anggaran | Migrasi `notifications` + model; pembuatan notifikasi 80%/100% dengan `dedupe_key`; helper penulisan notifikasi dipakai lintas modul. File: `database/migrations/*_create_notifications_table.php`, `app/Models/Notification.php`, `app/Services/BudgetService.php` | H | T-29 | 5 | Done |
| T-32 | ReportService | Agregasi arus kas, komposisi kategori (maks. 6 + Lainnya), tren 6 bulan, per akun, perbandingan periode; transfer dikecualikan. File: `app/Services/ReportService.php`, `tests/Unit/ReportServiceTest.php` | H | T-21 | 7 | Done |
| T-33 | Dashboard | Stat tile (saldo, pemasukan, pengeluaran, kas bersih), grafik tren, top 5 kategori, progres anggaran, panel "Perlu perhatian", 5 transaksi terbaru, empty state. File: `DashboardController.php`, `views/pages/dashboard.blade.php` | H | T-32, T-31 | 8 | Done |
| T-34 | Halaman laporan | Filter periode, tab tampilan, grafik + tabel, toggle "Lihat tabel", delta periode pembanding (hanya bila lengkap). File: `ReportController.php`, `views/pages/reports/index.blade.php`, `resources/js/charts.js` | H | T-32 | 7 | Done |
| T-35 | Test anggaran & laporan | Realisasi termasuk subkategori, alert hanya sekali per ambang, angka grafik = tabel, transfer tidak dihitung. File: `tests/Feature/BudgetTest.php`, `tests/Feature/ReportTest.php` | H | T-33, T-34 | 6 | Done |

**Kriteria keluar M3:** pengguna bisa memantau kondisi keuangan bulan berjalan dari satu dashboard dan mengevaluasinya lewat laporan.

---

## 7. M4 — Hutang, Piutang, dan Tagihan Berulang

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-36 | Tabel & model hutang | Migrasi `debts` (`type`, `principal`, `principal_transaction_id`, `status`) + model, status turunan dari sisa pembayaran. File: `database/migrations/*_create_debts_table.php`, `app/Models/Debt.php` | H | T-20 | 4 | Done |
| T-37 | Catat hutang/piutang | `DebtService::store` dengan opsi "catat ke saldo akun" (transaksi `debt_principal`), form + validasi `due_date >= start_date`, `principal > 0`. File: `app/Services/DebtService.php`, `DebtController.php`, `Requests/Debt/StoreDebtRequest.php`, `views/pages/debts/*` | H | T-36 | 6 | Done |
| T-38 | Pembayaran hutang/piutang | Migrasi `debt_payments`; `recordPayment` atomik (payment + transaksi + status), validasi nominal ≤ sisa, hapus pembayaran menghapus transaksi tertaut & hitung ulang status. File: `database/migrations/*_create_debts_table.php` (berisi `debt_payments`), `DebtService.php`, `DebtPaymentController.php` | H | T-37 | 7 | Done |
| T-39 | Halaman detail hutang/piutang | Ringkasan sisa & status, riwayat pembayaran, modal bayar, badge `lunas`/`partial`/`terlambat`, umur piutang + urutan default. File: `views/pages/debts/{index,show}.blade.php` | H | T-38, T-07 | 6 | Done |
| T-40 | Tabel & model tagihan berulang | Migrasi `recurring_bills` (`frequency`, `due_day`, `auto_create`, `next_run_date`, `last_generated_at`), model + cast. File: `database/migrations/*_create_recurring_bills_table.php`, `app/Models/RecurringBill.php` | H | T-17, T-14 | 3 | Done |
| T-41 | RecurringBillService | Hitung `next_run_date` (termasuk bulan pendek), generate + catch-up loop, idempotensi via unique guard, jeda/lanjut/hentikan (resume tanpa backfill). File: `app/Services/RecurringBillService.php`, `tests/Feature/RecurringBillTest.php` | H | T-40, T-19 | 8 | Done |
| T-42 | Command & jadwal generate | `bills:generate`, `Schedule::command(...)->dailyAt('00:05')` + `withoutOverlapping()`, tulis heartbeat cache. File: `app/Console/Commands/GenerateRecurringBills.php`, `routes/console.php` | H | T-41 | 3 | Done |
| T-43 | Halaman tagihan berulang | Daftar + status jadwal (akan datang/jatuh tempo/terlewat), CRUD template, aksi jeda/lanjut/hentikan, mode "hanya pengingat", catat manual dari template. File: `RecurringBillController.php`, `Requests/RecurringBill/*`, `views/pages/bills/*` | H | T-41 | 7 | Done |
| T-44 | Test kewajiban | Sisa & status, pembayaran melebihi sisa ditolak, atomik (gagal di tengah tidak menyisakan data), idempotensi generate, catch-up 3 periode terlewat, jeda/resume. File: `tests/Feature/DebtTest.php`, `tests/Feature/RecurringBillTest.php` | H | T-39, T-42, T-43 | 8 | Done |

**Kriteria keluar M4:** tidak ada kewajiban yang terlewat tanpa jejak, dan generate tagihan aman dijalankan berulang.

---

## 8. M5 — Tabungan, Pengingat, dan Ekspor

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-45 | Tabel & model tabungan | Migrasi `savings_goals` + `savings_contributions`, model + relasi, constraint kontribusi ≤ sisa target di service. File: `database/migrations/*_create_savings_*.php`, `app/Models/SavingsGoal.php`, `SavingsContribution.php` | H | T-11 | 3 | Todo |
| T-46 | SavingsService | Kontribusi, progres, status `active/achieved/cancelled`, `achieved_at` otomatis, hapus kontribusi mengembalikan status. File: `app/Services/SavingsService.php`, `tests/Unit/SavingsServiceTest.php` | H | T-45 | 4 | Todo |
| T-47 | Halaman tabungan | Daftar kartu target, halaman detail + timeline kontribusi, modal tambah kontribusi, badge "Tercapai". File: `SavingsGoalController.php`, `SavingsContributionController.php`, `views/pages/savings/*` | H | T-46, T-07 | 6 | Todo |
| T-48 | ReminderService & command | Kumpulkan item jatuh tempo (≤7 hari / terlambat), dedupe per item per hari, `reminders:dispatch` + jadwal 06:00. File: `app/Services/ReminderService.php`, `app/Console/Commands/DispatchDueReminders.php`, `routes/console.php` | H | T-31, T-38, T-41 | 6 | Todo |
| T-49 | Notifikasi & panel perhatian | Halaman notifikasi, tandai dibaca/semua dibaca, badge lonceng, panel dashboard dengan urutan prioritas `APPLICATION_FLOW.md` §14. File: `NotificationController.php`, `views/pages/notifications/index.blade.php`, `views/pages/dashboard.blade.php` | H | T-48 | 5 | Todo |
| T-50 | Ekspor CSV | Stream hasil query sesuai filter, nama berkas `transaksi-YYYY-MM.csv`, throttle 5/menit, tanpa penyimpanan permanen. File: `ReportController@export`, `app/Services/ReportService.php`, `routes/web.php` | M | T-34 | 4 | Todo |
| T-51 | Test tabungan, pengingat, ekspor | Kontribusi melebihi target ditolak, notifikasi tidak duplikat, isi CSV sesuai filter & format tanggal. File: `tests/Feature/SavingsTest.php`, `ReminderTest.php`, `ExportTest.php` | H | T-47, T-49, T-50 | 5 | Todo |

**Kriteria keluar M5:** target tabungan terukur, pengingat tidak spam, dan data bisa diekspor.

---

## 9. M6 — Kualitas & Non-Fungsional

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-52 | Audit otorisasi menyeluruh | Telusuri semua query: pastikan ber-scope `user_id`; tambah test akses silang untuk setiap resource; cek `$fillable` tidak memuat `user_id`, `direction`, `source`. File: seluruh controller/model, `tests/Feature/Security/*` | H | M5 | 6 | Todo |
| T-53 | Performa & anti N+1 | `preventLazyLoading` non-produksi, eager loading daftar, ukur query per halaman (target ≤8 daftar, ≤12 dashboard), perbaiki temuan. File: `AppServiceProvider`, controller, catatan di `docs/ARCHITECTURE.md` bila menyimpang | H | M5 | 5 | Todo |
| T-54 | Aksesibilitas | Label & `aria-describedby`, `aria-label` ikon, focus ring, skip link, kontras light/dark, alternatif tabel grafik. File: `resources/views/components/*`, `layouts/*` | H | T-49 | 6 | Todo |
| T-55 | Responsif 360/768/1280 | Verifikasi setiap halaman, sticky action bar mobile, tabel scroll horizontal, tanpa overflow. File: `resources/views/*` | H | T-49 | 5 | Todo |
| T-56 | Dark mode menyeluruh | Semua halaman & komponen, persistensi `localStorage`, default `prefers-color-scheme`, tanpa `#000`. File: `resources/js/app.js`, `layouts/app.blade.php`, views | H | T-54 | 5 | Todo |
| T-57 | Halaman error kustom | 403/404/419/429/500 berbahasa Indonesia + ID referensi log; render via `bootstrap/app.php`. File: `resources/views/errors/*`, `bootstrap/app.php` | M | T-52 | 3 | Todo |
| T-58 | Audit state halaman | Pastikan setiap halaman punya loading, kosong, sukses, error sesuai `DESIGN_SYSTEM.md` §15. File: views terkait | M | T-55 | 4 | Todo |
| T-59 | Backup & restore | Skrip `mysqldump` harian + retensi 14 hari + uji restore ke DB sementara; dokumentasi langkah restore. File: `scripts/backup.sh`, `README.md` | H | M5 | 3 | Todo |
| T-60 | Health check & indikator sistem | `/up`, heartbeat scheduler, peringatan heartbeat > 2 jam di Pengaturan, versi aplikasi. File: `routes/web.php`, `SettingsController.php`, `views/pages/settings/*` | M | T-42, T-48 | 3 | Todo |
| T-61 | Build & cache pass | `config:cache`, `route:cache`, `view:cache`, `npm run build`, ukur Lighthouse (Performance ≥90, Accessibility ≥90). File: konfigurasi deploy, `vite.config.js` | M | T-58 | 4 | Todo |

**Kriteria keluar M6:** seluruh NFR `PRD.md` §5 terverifikasi, bukan diasumsikan.

---

## 10. M7 — Rilis & Dokumentasi

| ID | Task | Detail | Pri | Dep | Est | Status |
| --- | --- | --- | --- | --- | --- | --- |
| T-62 | Checklist deployment | Nginx (root `public/`, HSTS, header keamanan), PHP-FPM, permission `storage`/`bootstrap/cache`, cron `schedule:run`, `.env` produksi, urutan perintah deploy. File: `README.md` | H | T-61 | 4 | Todo |
| T-63 | Uji end-to-end manual | Jalankan journey `APPLICATION_FLOW.md` §18 (hari pertama, minggu pertama, akhir bulan) + daftar error §17; catat hasil. File: `TASKS.md` §11 | H | T-62 | 5 | Todo |
| T-64 | Sinkronisasi dokumentasi | Cocokkan FR ↔ implementasi, perbarui `ARCHITECTURE.md`/`APPLICATION_FLOW.md` bila ada penyimpangan, tandai status dokumen final. File: `docs/*`, `TASKS.md` | M | T-63 | 3 | Todo |
| T-65 | Tag rilis v1.0 | `CHANGELOG.md` berisi ringkasan fitur & batasan V1; tag Git `v1.0.0` setelah seluruh task High selesai. File: `CHANGELOG.md` | M | T-64 | 2 | Todo |

---

## 11. Log Progres

| Tanggal | Task | Status | Catatan |
| --- | --- | --- | --- |
| 2026-11-29 | — | — | Persetujuan: FR-22 penyesuaian saldo, wajib ganti password awal, DS-01…DS-04 termasuk sidebar collapsible. Task T-66…T-69 ditambahkan. |
| 2026-11-29 | T-01 | Done | Scaffold Laravel Framework 12.74.0 (PHP 8.2+, skeleton Tailwind v4). `app.timezone=Asia/Jakarta`; locale/fallback `id`, faker `id_ID`; `.env.example` tanpa secret. `php artisan test` 2 passed. DB test masih SQLite (menunggu T-03/T-10). |
| 2026-11-29 | T-02 | Done | Tailwind CSS 4.3.5 + Flowbite 4.0.2 + Alpine.js 3.17.5 + Vite 7.3.8. Flowbite v4 diimpor via `@plugin`/`@source` di `app.css`; `initFlowbite()` dipanggil manual setelah DOM siap (tidak auto-init lagi). `npm run build` sukses; halaman `/` merespons 200 dengan asset ter-hash. Token navy & darkMode `class` menyusul di T-05. |
| 2026-11-29 | T-03 | Done | **Keputusan pemilik: development & test memakai SQLite, MySQL 8 hanya untuk production.** `.env`/`.env.example` memakai SQLite dengan blok MySQL produksi terkomentar; test memakai SQLite `:memory:`. Migrasi bawaan `Ran`; `php artisan test` 2 passed. Dokumen `ERD.md`/`ARCHITECTURE.md` disesuaikan: hindari `DATE_FORMAT`, gunakan `Period`/`whereBetween`; `CHECK` hanya di MySQL, validasi bisnis di aplikasi. |
| 2026-11-29 | T-04 | Done | Breeze 2.4 (Blade) terpasang. Installer menurunkan Tailwind ke v3; dikembalikan ke **Tailwind v4** (`@tailwindcss/vite`, `@theme`) dan `tailwind.config.js`/`postcss.config.js` dihapus. Registrasi publik dihapus (route, controller, view, test); login/reset/konfirmasi diterjemahkan ke Bahasa Indonesia dan memakai token `primary`/`neutral`. `php artisan test` 23 passed. Catatan: `breeze:install` menambahkan halaman profil + hapus akun, akan dihardening di T-13. |
| 2026-11-29 | T-05 | Done | Token desain terdaftar di `resources/css/app.css`: palet `primary-50…950` (navy), `neutral-0…950` (slate), semantik `income/expense/warning/info` (+ soft/border/text), font Inter, dan `@custom-variant dark` (strategi class). `npm run build` sukses; CSS hasil build memuat `--color-primary-700:#24406b`. |
| 2026-11-29 | T-07 | Done | 11 komponen UI di `resources/views/components/ui/`: button (5 varian, 3 ukuran, loading), input, select, badge, card, stat, modal (Alpine `x-trap`, plugin `@alpinejs/focus`), toast (4 dtk / 8 dtk dengan aksi / error permanen), empty state, pagination, ikon Heroicons inline. `UiComponentsTest` 7 passed. |
| 2026-11-29 | T-08 | Done | `App\Support\Money` (format/parse rupiah, nominal negatif), `Period` (rentang bulan, navigasi, contains, label id), `Frequency` (daily/weekly/monthly/yearly, akhir bulan & tahun kabisat, firstOnOrAfter). 13 unit test passed. |
| 2026-11-29 | T-09 | Done | `config/finance.php` (IDR, ambang 80/100, pengingat `[3,1,0]`, panel perhatian 7 hari); `RateLimiter::for('login')` 5/15 menit diterapkan ke POST login; `preventLazyLoading` non-produksi. `docs/ARCHITECTURE.md` §13 diselaraskan dengan PRD FR-18. |
| 2026-11-29 | T-10 | Done | Fondasi test SQLite `:memory:`; `tests/TestCase.php` menyediakan `createOwner()` dan `freezeAt()`; `FoundationTest` memverifikasi timezone, locale, driver DB, helper waktu, factory, dan config bisnis. Factory Account/Category sengaja menunggu modelnya di T-15/T-17 agar tidak ada referensi ke class yang belum ada. |
| 2026-11-29 | T-06 | Done | Layout aplikasi baru: sidebar navy 240px, topbar sticky 64px, skip link, toast flash, lonceng notifikasi (placeholder sampai T-31), toggle tema (localStorage + prefers-color-scheme), dropdown akun + logout, nav difilter `Route::has()` agar tidak ada tautan mati. Dashboard memakai `x-ui.*`. |
| 2026-11-29 | T-69 | Done | Sidebar collapsible 240px ⇄ rail 72px dengan transisi 200ms, default collapse 1024–1279px (expand ≥1280px), persist `localStorage`, tooltip hover/fokus, label `sr-only`, toggle topbar `aria-expanded` + `aria-controls`, drawer 280px di mobile. |
| 2026-11-29 | T-69 | Fix | (1) Teks "Dashboard" muncul di atas menu Pengaturan karena tooltip berada di dalam `<nav>` yang scroll; tooltip dipindah keluar area scroll. (2) Sidebar melompat 280px → 72/240px setiap navigasi; state collapse sekarang ditetapkan di `<head>` lewat `data-sidebar-collapsed` + CSS sebelum paint, sehingga lebar sudah final pada frame pertama. (3) Kotak hitam saat hover adalah tooltip; pemicu mouse dihapus, tooltip hanya tampil pada fokus keyboard (`:focus-visible`). Scrollbar nav dibuat tipis. Diverifikasi Chromium headless: lebar 72px sejak frame pertama dan tooltip tidak muncul saat hover. |
| 2026-11-29 | T-11 | Done | Migrasi `last_login_at`; cast `datetime` + `must_change_password` boolean; relasi `accounts()`/`categories()`; trait `BelongsToUser` (`scopeForUser`) dipakai model finansial. Relasi entitas lain ditambahkan saat modelnya dibuat di M2–M5. |
| 2026-11-29 | T-12 | Done | Command `app:create-owner` (opsi non-interaktif atau prompt; password tersembunyi, min. 8 karakter, email unik). Membuat user terverifikasi dengan `must_change_password=1`, akun "Tunai", dan 18 kategori bawaan (7 induk pengeluaran + subkategori + 4 pemasukan) via `FinanceDefaultsSeeder` yang idempoten. |
| 2026-11-29 | T-13 | Done | Halaman `/settings`: ganti password (invalidasi sesi DB lain + `remember_token`), daftar sesi + akhir sesi/semua perangkat lain, info login terakhir. Rate limit login 5/15 menit, session 120 menit. Pesan `auth`, `passwords`, dan `validation` dalam Bahasa Indonesia. Registrasi publik dan hapus-akun-sendiri dihapus (single owner). |
| 2026-11-29 | T-14 | Done | Migrasi `accounts` (unique `user_id+name`, `initial_balance` signed, index status/urutan), model `Account` dengan cast, scope `active`/`ordered`, label tipe, factory. |
| 2026-11-29 | T-15 | Done | CRUD akun via modal di `/accounts`: tambah, ubah, arsip/aktifkan (tanpa hard delete). Nama unik case-insensitive; input rupiah di-parse ke integer; saldo awal tidak dapat diubah lewat edit (PRD FR-04) — perubahan nanti lewat penyesuaian saldo T-66/T-67. |
| 2026-11-29 | T-16 | Done | Migrasi `categories` self-reference, unique `(user_id,type,name,parent_id)`, index parent/tipe; model `Category` dengan relasi induk/anak, scope, label tipe, daftar ikon tetap, factory. |
| 2026-11-29 | T-17 | Done | CRUD kategori di `/categories`: tab pemasukan/pengeluaran, maksimal 2 level, tipe induk harus sama, validasi unik root case-insensitive (NULL MySQL), nonaktifkan/aktifkan, larangan pindah level jika punya anak. |
| 2026-11-29 | T-18 | Done | Test auth (pesan Indonesia, rate limit 5/15, `last_login_at`), settings (ganti password + sesi, banner), CRUD akun/kategori, validasi, dan akses lintas pengguna → 404. Total suite **77 test / 208 assertion** lulus. |
| 2026-11-29 | T-68 | Done | Banner "Anda masih menggunakan password awal" di layout (tidak memblokir), tautan ke `#keamanan`; flag di-reset saat password diganti; command owner menetapkan flag awal; test banner muncul/hilang. |
| 2026-11-29 | T-19 | Done | Migrasi `transactions`: nominal unsigned, tanggal DATE, `transfer_group_id`, `source`, soft delete, seluruh index ERD, unique guard `(recurring_bill_id,date)`, `CHECK amount > 0` hanya MySQL. FK `recurring_bills` ditunda ke M4 karena tabelnya belum ada. |
| 2026-11-29 | T-20 | Done | Model `Transaction`: relasi account/category, cast, soft delete, scope `forUser/inPeriod/income/expense/transfer/forCashFlow`, label tipe/sumber, helper transfer/penyesuaian/editable. |
| 2026-11-29 | T-21 | Done | `BalanceService`: saldo semua akun dalam satu query agregasi `groupBy`, saldo per akun, kekayaan bersih (akun aktif), arus kas periode (transfer & penyesuaian dikecualikan). Test campuran income/expense/transfer/soft delete. |
| 2026-11-29 | T-22 | Done | Form Request + `TransactionService` menyimpan income/expense; `direction`/`source` diisi service (tidak fillable), policy `TransactionPolicy`, validasi akun/kategori aktif dan tipe kategori. |
| 2026-11-29 | T-23 | Done | Daftar transaksi dengan filter periode/tipe/akun/kategori/kata kunci/nominal via query string, pagination 20, subtotal footer (tanpa transfer/penyesuaian), empty state + reset. Transfer ditampilkan sebagai satu aktivitas `Tunai → BCA`. |
| 2026-11-29 | T-24 | Done | Form tab pengeluaran/pemasukan/transfer, komponen `money-input` (format rupiah progressive enhancement), date picker maks. hari ini, default akun/kategori terakhir, panel dampak saldo. Dampak anggaran menunggu M3. |
| 2026-11-29 | T-25 | Done | Edit/hapus hanya untuk `source = manual` dan bukan transfer; soft delete; modal konfirmasi menyebut objek; toast "Urungkan" 8 detik dengan restore POST. |
| 2026-11-29 | T-26 | Done | `TransferService::execute` membuat dua baris + UUID grup dalam satu `DB::transaction`; validasi akun berbeda; hapus per grup; UI form transfer + ringkasan saldo. |
| 2026-11-29 | T-27 | Done | Test saldo setelah create/edit/hapus/restore, transfer tidak mengubah kekayaan bersih, hapus grup, akses silang 404, validasi nominal/tanggal/kategori/akun. Total suite **100 test / 278 assertion**. |
| 2026-11-29 | T-66 | Done | `TransactionService::adjustBalance()` atomik: hitung selisih terhadap saldo sistem, buat satu transaksi `source = adjustment` (income/expense sesuai tanda), selisih 0 tidak membuat transaksi, `initial_balance` tidak berubah. |
| 2026-11-29 | T-67 | Done | Aksi "Sesuaikan saldo" pada akun dengan pratinjau selisih, label "Penyesuaian" di riwayat, tidak dapat diedit, saldo akun memakai `current_balance` dari `BalanceService`. Dashboard dasar ikut memakai angka ledger nyata. |
| 2026-11-29 | T-28 | Done | Migrasi `budgets` + unique `(user_id,category_id,period)`, index periode, model `Budget` + relasi kategori + factory; `CHECK amount > 0` di MySQL. |
| 2026-11-29 | T-29 | Done | `BudgetService`: realisasi termasuk subkategori, satu query agregasi untuk semua kategori, sisa/persentase, salin periode sebelumnya (lewati yang sudah ada), dan pengecekan ambang. |
| 2026-11-29 | T-30 | Done | Halaman `/budgets`: navigasi periode, progress bar 80/100, modal tambah/ubah, salin bulan lalu + ringkasan hasil, peringatan total anggaran > pemasukan, empty state. |
| 2026-11-29 | T-31 | Done | Tabel/model `notifications` (UUID), `NotificationService` dengan dedupe, alert 80/100 sekali per kategori/periode, dipanggil setelah transaksi pengeluaran dibuat/diubah. Panel "Perlu perhatian" di dashboard. |
| 2026-11-29 | T-32 | Done | `ReportService`: arus kas, komposisi kategori induk (6 + Lainnya), per akun, tren 6 bulan, perbandingan periode; transfer & penyesuaian dikecualikan. |
| 2026-11-29 | T-33 | Done | Dashboard: stat tile, grafik tren Chart.js, top 5 kategori, progres anggaran, panel perhatian, 5 transaksi terbaru, empty state; semua angka dari ledger. |
| 2026-11-29 | T-34 | Done | `/reports`: filter bulan, tab arus kas/kategori/akun/tren, grafik Chart.js + toggle tabel, delta periode sebelumnya, catatan pengecualian transfer/penyesuaian. Chart.js dimuat per halaman. |
| 2026-11-29 | T-35 | Done | Test realisasi termasuk subkategori, alert tidak duplikat, salin anggaran, validasi unik, komposisi 6+Lainnya, pengecualian transfer/penyesuaian, tren 6 bulan, render dashboard/laporan. Total suite **110 test / 325 assertion**. |
| 2026-11-29 | T-36 | Done | Migrasi `debts` (tipe, principal, status, FK transaksi pokok) + model `Debt` (relasi, scope `ofType`/`overdue`, `remainingAmount`, `isOverdue`, `ageInDays`) + factory. Catatan: tabel `debt_payments` dibuat dalam migration yang sama, bukan file terpisah. |
| 2026-11-29 | T-37 | Done | `DebtService::store` atomik; opsi "catat ke saldo" membuat transaksi `debt_principal` (income untuk hutang, expense untuk piutang). Form + validasi `principal > 0`, `due_date >= start_date`, dan akun milik pengguna. |
| 2026-11-29 | T-38 | Done | `recordPayment` atomik (payment + transaksi + status), nominal ≤ sisa, hapus pembayaran menghapus transaksi tertaut (soft delete) lalu hitung ulang status; pesan sisa memakai `Money::format`. |
| 2026-11-29 | T-39 | Done | Daftar & detail hutang/piutang: sisa, status, badge terlambat, umur piutang dengan urutan terlama, riwayat pembayaran, modal bayar, dan empty state. |
| 2026-11-29 | T-40 | Done | Migrasi `recurring_bills` (`frequency`, `due_day`, `auto_create`, `next_run_date`, `last_generated_at`, FK akun/kategori) + model `RecurringBill` (scope `due`, `isReminderOnly`, `scheduleLabel`) + factory. |
| 2026-11-29 | T-41 | Done | `RecurringBillService`: `next_run_date` menyesuaikan bulan pendek via `Frequency`, generate + catch-up loop, idempotensi `(recurring_bill_id,date)` termasuk transaksi soft-deleted, jeda/lanjut tanpa backfill, hentikan permanen. Test ditempatkan di `tests/Feature/RecurringBillTest.php` agar mencakup service, HTTP, dan command sekaligus. |
| 2026-11-29 | T-42 | Done | Command `bills:generate` + jadwal `dailyAt('00:05')` timezone Asia/Jakarta, `withoutOverlapping()`, heartbeat `scheduler:last_run`; test command memverifikasi output dan cache. |
| 2026-11-29 | T-43 | Done | Halaman `/bills`: daftar + status jadwal (terlewat/hari ini/berikutnya), CRUD template, jeda/lanjut/hentikan, mode "hanya pengingat", catat manual dari template dengan guard tanggal duplikat. |
| 2026-11-29 | T-44 | Done | 29 feature test baru (`DebtTest` 15, `RecurringBillTest` 14): sisa & status, pembayaran melebihi sisa, atomisitas, idempotensi, catch-up 3+ periode, jeda/resume, akses silang 404. Perbaikan yang ditemukan test: kolom DATE dinormalisasi ke `Y-m-d` (SQLite menyimpan datetime), N+1 `paidAmount()` pada daftar dihilangkan, dan pesan validasi memakai format rupiah. Total suite **139 test / 529 assertion** lulus. |

---

## 12. Jalur Kritis

Urutan minimum agar aplikasi bisa dipakai (High priority):

```text
T-01 → T-02 → T-03 → T-04 → T-05 → T-07 → T-06
  → T-11 → T-12 → T-14 → T-16
  → T-19 → T-20 → T-21 → T-22 → T-23 → T-24 → T-25 → T-26 → T-27
  → T-28 → T-29 → T-32 → T-33 → T-34
  → T-36 → T-37 → T-38 → T-40 → T-41 → T-42 → T-43
  → T-45 → T-46 → T-48 → T-49
```

Perkiraan jalur kritis: **±170 jam**, dari total **320 jam** seluruh 69 task. Pada kapasitas 30 jam/minggu untuk satu orang, perkiraan realistis **5–7 minggu** sampai V1 bisa dipakai.

Task tambahan T-66…T-69 berprioritas Mid sehingga tidak memperpanjang jalur kritis, tetapi T-69 (sidebar collapsible) harus selesai sebelum T-55 (uji responsif).

---

## 13. Backlog (Belum Dijadwalkan)

| ID | Item | Alasan ditunda | Tindakan berikutnya |
| --- | --- | --- | --- |
| B-03 | Tagihan berulang dengan nominal variabel | Butuh desain alur konfirmasi (AF-03) | Riset kebutuhan setelah V1 dipakai |
| B-04 | Ekspor laporan ke PDF | CSV sudah memenuhi FR-21 | Evaluasi setelah V1 |
| B-05 | Import mutasi bank (CSV/OFX) | Out of scope V1 | V2 |
| B-06 | Multi-user / dompet keluarga | Out of scope V1 | V2, skema sudah menyiapkan `user_id` |
| B-07 | PWA / mode offline | Out of scope V1 | V2 |

> **Dipindahkan keluar backlog (disetujui 29 Nov 2026):** B-01 Penyesuaian saldo → **T-66, T-67** (+ FR-22 di `PRD.md`); B-02 Wajib ganti password awal → **T-68**. Sidebar collapsible (DS-04) juga disetujui masuk V1 → **T-69**.

---

## 14. Risiko Jadwal

| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Setup frontend (T-02/T-05) molor karena versi Tailwind/Flowbite belum pasti | Menghambat seluruh UI | Putuskan versi saat T-01, jangan menunda ke tengah |
| Perhitungan saldo (T-21) tidak akurat | Seluruh laporan salah | Test dibuat sebelum UI (T-27) |
| Alur hutang (T-37/T-38) bercabang saat implementasi | Scope melebar | Keputusan "catat ke saldo" sudah didefinisikan di ERD §4.8; jangan menambah aturan baru |
| Scheduler tidak teruji di server (T-42) | Tagihan tidak tercatat | Uji catch-up dengan `travelTo`, verifikasi cron di T-62 |
| Audit otorisasi (T-52) dilakukan terlalu akhir | Risiko kebocoran data | Test akses silang ditulis sejak T-18, bukan hanya di M6 |
