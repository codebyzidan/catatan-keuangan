# ERD — Saku: Manajemen Keuangan Pribadi

| Item | Keterangan |
| --- | --- |
| Dokumen | Entity Relationship Diagram & spesifikasi skema database |
| Versi | 1.0 |
| Status | Draft — menunggu review |
| Tanggal | 29 November 2026 |
| Acuan kebutuhan | `docs/PRD.md` (v1.0) |
| DBMS | Produksi: MySQL 8.0+ (InnoDB, utf8mb4); development/test: SQLite |
| Konvensi | Laravel 12 — snake_case, plural, `id` bigint unsigned |

> Dokumen ini **hanya** memuat desain data. Kebutuhan produk, aturan bisnis tingkat fitur, dan prioritas tetap berada di `docs/PRD.md` agar tidak terjadi duplikasi sumber kebenaran.

---

## 1. Konvensi Skema

| Aspek | Ketentuan |
| --- | --- |
| Nama tabel | plural snake_case (`transactions`, `savings_goals`) |
| Primary key | `id` — `BIGINT UNSIGNED AUTO_INCREMENT` |
| Foreign key | `BIGINT UNSIGNED`, nama `<entitas>_id`, wajib memiliki index |
| Uang | `BIGINT UNSIGNED` dalam **rupiah penuh** (tanpa sen), selalu > 0 |
| Tanggal transaksi | `DATE` (bukan `DATETIME`) agar periode laporan tidak terpengaruh jam |
| Waktu sistem | `TIMESTAMP` dalam UTC, ditampilkan `Asia/Jakarta` |
| Boolean | `TINYINT(1)`, default `0`/`1` |
| Enum | `VARCHAR` + `CHECK`/validasi aplikasi (bukan `ENUM` MySQL) agar penambahan nilai tidak butuh `ALTER TABLE` |
| Timestamps | `created_at`, `updated_at` (`NULL` allowed) pada semua tabel |
| Soft delete | Hanya `transactions` (`deleted_at`) — ledger keuangan tidak boleh hilang permanen |
| Kepemilikan data | Setiap tabel **induk** memiliki `user_id`. Tabel anak (pembayaran, kontribusi) mewarisi pemilik dari induk |
| Penghapusan data | `users` → cascade; `accounts`/`categories`/`recurring_bills` → arsip (`is_active`/`status`), bukan hapus; transaksi → soft delete |

### Aturan penamaan relasi

- Satu arah, eksplisit di model: `belongsTo`/`hasMany` tanpa nama magic.
- Semua query finansial wajib melalui scope `forUser($user)` → `where('user_id', ...)` atau via relasi induk.

---

## 2. Diagram ERD

```mermaid
erDiagram
    users ||--o{ accounts : "memiliki"
    users ||--o{ categories : "memiliki"
    users ||--o{ transactions : "mencatat"
    users ||--o{ budgets : "menyusun"
    users ||--o{ savings_goals : "menargetkan"
    users ||--o{ debts : "mencatat"
    users ||--o{ recurring_bills : "mengatur"
    users ||--o{ notifications : "menerima"

    accounts ||--o{ transactions : "terdampak"
    accounts ||--o{ recurring_bills : "sumber dana"
    accounts ||--o{ debt_payments : "dibayar dari"
    accounts ||--o{ debts : "sumber dana"
    accounts |o--o{ savings_goals : "opsional"

    categories ||--o{ transactions : "mengelompokkan"
    categories ||--o{ budgets : "dianggarkan"
    categories ||--o{ recurring_bills : "mengelompokkan"
    categories ||--o{ categories : "subkategori"

    recurring_bills ||--o{ transactions : "menghasilkan"
    debts ||--o{ debt_payments : "dibayar"
    debts |o--o| transactions : "pokok hutang"
    debt_payments |o--o| transactions : "memicu"
    savings_goals ||--o{ savings_contributions : "menerima"
```

Legenda: `||--o{` = satu ke banyak (opsional), `|o--o|` = satu ke satu (opsional).

---

## 3. Matriks Relasi

| Induk | Anak / Tujuan | Kardinalitas | On Delete |
| --- | --- | --- | --- |
| `users` | `accounts`, `categories`, `transactions`, `budgets`, `savings_goals`, `debts`, `recurring_bills`, `notifications` | 1 : N | `CASCADE` |
| `accounts` | `transactions`, `recurring_bills`, `debts`, `debt_payments` | 1 : N | `RESTRICT` (akun diarsipkan, bukan dihapus) |
| `accounts` | `savings_goals` | 1 : N (opsional) | `SET NULL` |
| `categories` | `transactions`, `budgets`, `recurring_bills` | 1 : N | `RESTRICT` |
| `categories` | `categories` (`parent_id`) | 1 : N (maks. 2 level) | `CASCADE` |
| `recurring_bills` | `transactions` | 1 : N | `SET NULL` (riwayat transaksi tetap ada) |
| `debts` | `debt_payments` | 1 : N | `CASCADE` |
| `debts` | `transactions` (`principal_transaction_id`) | 1 : 0..1 | `SET NULL` |
| `debt_payments` | `transactions` | 1 : 0..1 | `SET NULL` |
| `savings_goals` | `savings_contributions` | 1 : N | `CASCADE` |

---

## 4. Definisi Tabel

### 4.1 `users`

Akun pemilik aplikasi (V1: satu akun, dibuat lewat seeder).

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| name | VARCHAR(100) | no | — | Nama tampilan |
| email | VARCHAR(255) | no | — | Login, unik |
| email_verified_at | TIMESTAMP | yes | NULL | Verifikasi email |
| password | VARCHAR(255) | no | — | Hash bcrypt/argon2 |
| remember_token | VARCHAR(100) | yes | NULL | "Ingat saya" |
| must_change_password | TINYINT(1) | no | 0 | 1 = tampilkan kewajiban ganti password awal (di-set oleh command pembuatan pemilik) |
| last_login_at | TIMESTAMP | yes | NULL | Ditampilkan di halaman keamanan |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `UNIQUE (email)`.

**Catatan:** tabel `password_reset_tokens` dan `sessions` memakai skema bawaan Laravel; tidak diubah.

---

### 4.2 `accounts`

Sumber dana: tunai, rekening bank, e-wallet, kartu kredit.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| name | VARCHAR(100) | no | — | Contoh: "BCA", "GoPay" |
| type | VARCHAR(20) | no | `cash` | `cash`, `bank`, `ewallet`, `credit_card` |
| initial_balance | BIGINT | no | 0 | Saldo awal; **boleh negatif** untuk kartu kredit/cash advance |
| color | VARCHAR(7) | yes | NULL | Hex `#RRGGBB` |
| icon | VARCHAR(50) | yes | NULL | Nama ikon |
| is_active | TINYINT(1) | no | 1 | 0 = diarsipkan |
| sort_order | SMALLINT UNSIGNED | no | 0 | Urutan tampil |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `UNIQUE (user_id, name)`, `INDEX (user_id, is_active, sort_order)`.

**Aturan:** saldo tidak disimpan (computed, lihat §6.2). Akun dengan transaksi tidak boleh dihapus — hanya `is_active = 0`.

---

### 4.3 `categories`

Klasifikasi pemasukan/pengeluaran, maksimal 2 level.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| parent_id | BIGINT UNSIGNED | yes | NULL | FK → `categories.id`; NULL = kategori utama |
| name | VARCHAR(100) | no | — | Contoh: "Makan", "Transport" |
| type | VARCHAR(10) | no | — | `income` atau `expense` |
| icon | VARCHAR(50) | yes | NULL | — |
| color | VARCHAR(7) | yes | NULL | — |
| is_active | TINYINT(1) | no | 1 | Disembunyikan dari form jika 0 |
| sort_order | SMALLINT UNSIGNED | no | 0 | — |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `UNIQUE (user_id, type, name, parent_id)`, `INDEX (user_id, parent_id)`, `INDEX (user_id, type, is_active)`.

**Aturan:**
- `categories.parent_id` harus memiliki `type` yang sama dengan induknya (divalidasi aplikasi).
- MySQL menganggap `NULL` berbeda pada unique index, sehingga keunikan kategori utama (`parent_id = NULL`) **wajib** divalidasi di Form Request.
- Kategori yang sudah dipakai transaksi tidak boleh dihapus; gunakan `is_active = 0`.

---

### 4.4 `transactions`

Ledger utama — satu baris per pergerakan uang pada satu akun.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| account_id | BIGINT UNSIGNED | no | — | FK → `accounts.id` |
| category_id | BIGINT UNSIGNED | yes | NULL | FK → `categories.id`; NULL untuk transfer |
| type | VARCHAR(10) | no | — | `income`, `expense`, `transfer` |
| direction | VARCHAR(3) | no | — | `in` / `out` — arah dana terhadap `account_id` |
| amount | BIGINT UNSIGNED | no | — | Nominal > 0 (selalu positif) |
| date | DATE | no | — | Tanggal transaksi (bisnis), bukan waktu input |
| note | VARCHAR(255) | yes | NULL | Catatan pengguna |
| transfer_group_id | CHAR(36) | yes | NULL | UUID pemersatu pasangan transfer |
| recurring_bill_id | BIGINT UNSIGNED | yes | NULL | FK → `recurring_bills.id`; terisi bila hasil generate |
| source | VARCHAR(20) | no | `manual` | `manual`, `recurring_bill`, `debt_payment`, `debt_principal`, `adjustment` |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |
| deleted_at | TIMESTAMP | yes | NULL | Soft delete |

**Index:**
- `INDEX (user_id, date)`
- `INDEX (user_id, type, date)`
- `INDEX (account_id, date)`
- `INDEX (category_id, date)`
- `INDEX (transfer_group_id)`
- `UNIQUE (recurring_bill_id, date)` — guard idempotensi generate tagihan berulang
- `INDEX (user_id, deleted_at, date)`

**Aturan:**
- `direction` diturunkan saat penulisan: `income` → `in`, `expense` → `out`, `transfer` → sesuai sisi akun. Disimpan (bukan dihitung tiap query) agar agregasi saldo cepat dan tidak ambigu.
- Transfer dibuat sebagai **dua baris** dengan `transfer_group_id` sama: satu `out` dari akun asal, satu `in` ke akun tujuan; `category_id = NULL`; kedua baris dibuat dalam satu database transaction.
- `type = transfer` tidak boleh dihitung sebagai pemasukan/pengeluaran pada laporan arus kas.
- Baris dengan `recurring_bill_id` tidak boleh diedit manual selain kategori/catatan; perubahan nominal dilakukan di template.
- Edit/hapus transaksi `source = debt_payment` / `debt_principal` hanya lewat modul hutang/piutang.
- `amount` dijaga > 0 oleh validasi + `CHECK (amount > 0)`.

---

### 4.5 `budgets`

Anggaran per kategori per bulan. Histori anggaran tetap tersimpan (tidak per periode tunggal).

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| category_id | BIGINT UNSIGNED | no | — | FK → `categories.id`, `type = expense` |
| period | CHAR(7) | no | — | Format `YYYY-MM`, contoh `2026-11` |
| amount | BIGINT UNSIGNED | no | — | Nominal anggaran > 0 |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `UNIQUE (user_id, category_id, period)`, `INDEX (user_id, period)`.

**Aturan:** realisasi dihitung dari transaksi `expense` pada kategori tersebut (termasuk subkategori) di rentang period, `deleted_at IS NULL`. Tidak ada kolom `used_amount` (dihindari data ganda).

---

### 4.6 `savings_goals`

Target tabungan.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| name | VARCHAR(100) | no | — | Contoh: "Dana Darurat" |
| target_amount | BIGINT UNSIGNED | no | — | Target nominal |
| account_id | BIGINT UNSIGNED | yes | NULL | FK → `accounts.id`; akun penampung (opsional) |
| deadline | DATE | yes | NULL | Tenggat target |
| status | VARCHAR(12) | no | `active` | `active`, `achieved`, `cancelled` |
| achieved_at | DATE | yes | NULL | Diisi otomatis saat tercapai |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `INDEX (user_id, status)`, `INDEX (user_id, deadline)`.

**Aturan:** total terkumpul = `SUM(savings_contributions.amount)`; tidak ada kolom saldo tersimpan. Target yang tercapai tidak dihapus, hanya berstatus `achieved`.

---

### 4.7 `savings_contributions`

Setoran/alokasi ke target tabungan.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| savings_goal_id | BIGINT UNSIGNED | no | — | FK → `savings_goals.id` |
| amount | BIGINT UNSIGNED | no | — | Nominal > 0 |
| date | DATE | no | — | Tanggal alokasi |
| note | VARCHAR(255) | yes | NULL | — |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `INDEX (savings_goal_id, date)`.

**Aturan:** kontribusi adalah **alokasi**, bukan pengeluaran — tidak membuat baris di `transactions` dan tidak mengurangi kekayaan bersih. Total kontribusi tidak boleh melebihi `target_amount`.

---

### 4.8 `debts`

Hutang (kewajiban) dan piutang (hak) dalam satu tabel.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| type | VARCHAR(12) | no | — | `debt` (saya berhutang) / `receivable` (orang berhutang) |
| counterparty | VARCHAR(100) | no | — | Nama orang/lembaga |
| principal | BIGINT UNSIGNED | no | — | Pokok pinjaman > 0 |
| account_id | BIGINT UNSIGNED | yes | NULL | FK → `accounts.id`; akun sumber/tujuan dana |
| principal_transaction_id | BIGINT UNSIGNED | yes | NULL | FK → `transactions.id`; transaksi pokok bila dicatat ke saldo |
| start_date | DATE | no | — | Tanggal pinjam |
| due_date | DATE | yes | NULL | Jatuh tempo |
| status | VARCHAR(12) | no | `unpaid` | `unpaid`, `partial`, `paid` |
| note | VARCHAR(255) | yes | NULL | — |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `INDEX (user_id, type, status)`, `INDEX (user_id, due_date)`, `INDEX (principal_transaction_id)`.

**Aturan:**
- Sisa = `principal - SUM(debt_payments.amount)`; status diturunkan dari sisa (`0` → `paid`, sebagian → `partial`).
- `due_date >= start_date`.
- Bila pengguna memilih "catat ke saldo akun", sistem membuat transaksi: `type = debt` → `income`, `type = receivable` → `expense`, `source = debt_principal`, lalu menyimpan id-nya di `principal_transaction_id`. Bila tidak dicatat, kolom ini `NULL` dan pokok tidak memengaruhi saldo.
- Penanda `terlambat` tidak disimpan; dihitung dari `due_date < today` dan `status != paid`.

---

### 4.9 `debt_payments`

Pembayaran hutang atau penerimaan pembayaran piutang.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| debt_id | BIGINT UNSIGNED | no | — | FK → `debts.id` |
| account_id | BIGINT UNSIGNED | no | — | FK → `accounts.id`; akun dana keluar/masuk |
| transaction_id | BIGINT UNSIGNED | yes | NULL | FK → `transactions.id`; transaksi otomatis terkait |
| amount | BIGINT UNSIGNED | no | — | Nominal pembayaran > 0 |
| date | DATE | no | — | Tanggal bayar |
| note | VARCHAR(255) | yes | NULL | — |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `INDEX (debt_id, date)`, `INDEX (account_id)`, `INDEX (transaction_id)`.

**Aturan:**
- `SUM(amount) <= debts.principal`.
- Setiap pembayaran membuat satu transaksi: `debt` → `expense`, `receivable` → `income`, `source = debt_payment`; dibuat atomik bersama baris pembayaran.
- Hapus pembayaran → hapus (soft) transaksi terkait dan hitung ulang status induk.

---

### 4.10 `recurring_bills`

Template tagihan berulang (langganan, listrik, internet).

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | no | auto | PK |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` |
| name | VARCHAR(100) | no | — | Contoh: "Internet IndiHome" |
| amount | BIGINT UNSIGNED | no | 0 | Perkiraan nominal; 0 = nominal diisi saat jatuh tempo |
| account_id | BIGINT UNSIGNED | no | — | FK → `accounts.id` |
| category_id | BIGINT UNSIGNED | no | — | FK → `categories.id`, `type = expense` |
| frequency | VARCHAR(10) | no | `monthly` | `daily`, `weekly`, `monthly`, `yearly` |
| start_date | DATE | no | — | Tanggal mulai |
| due_day | TINYINT UNSIGNED | yes | NULL | Tanggal jatuh tempo 1–31 (untuk `monthly`) |
| auto_create | TINYINT(1) | no | 1 | 1 = buat transaksi otomatis; 0 = hanya pengingat |
| status | VARCHAR(10) | no | `active` | `active`, `paused`, `stopped` |
| next_run_date | DATE | yes | NULL | Jadwal eksekusi berikutnya |
| last_generated_at | TIMESTAMP | yes | NULL | Eksekusi terakhir (indikator & catch-up) |
| note | VARCHAR(255) | yes | NULL | — |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `INDEX (user_id, status)`, `INDEX (next_run_date, status)`, `INDEX (account_id)`, `INDEX (category_id)`.

**Aturan:**
- `due_day` 29–31 pada bulan pendek disesuaikan ke hari terakhir bulan tersebut (disimpan di `next_run_date`, bukan di `due_day`).
- Idempotensi dijaga `UNIQUE (transactions.recurring_bill_id, transactions.date)`.
- `status = paused` → `next_run_date` dibekukan; `stopped` → tidak pernah dieksekusi lagi, riwayat tetap ada.
- Perubahan nominal berlaku untuk generate berikutnya; transaksi lama tidak diubah.

---

### 4.11 `notifications`

Notifikasi in-app (pengingat jatuh tempo, peringatan anggaran).

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| id | CHAR(36) | no | — | PK (UUID, skema bawaan Laravel) |
| user_id | BIGINT UNSIGNED | no | — | FK → `users.id` (denormalisasi untuk query cepat) |
| type | VARCHAR(50) | no | — | Klasifikasi notifikasi |
| title | VARCHAR(150) | no | — | Judul singkat |
| body | VARCHAR(500) | yes | NULL | Isi pesan |
| related_type | VARCHAR(50) | yes | NULL | Contoh: `budget`, `debt`, `recurring_bill` |
| related_id | BIGINT UNSIGNED | yes | NULL | Id entitas terkait (tanpa FK keras) |
| dedupe_key | VARCHAR(120) | yes | NULL | Pencegah notifikasi ganda, contoh `budget:80:12:2026-11` |
| read_at | TIMESTAMP | yes | NULL | NULL = belum dibaca |
| created_at / updated_at | TIMESTAMP | yes | NULL | — |

**Index:** `UNIQUE (dedupe_key)`, `INDEX (user_id, read_at, created_at)`, `INDEX (related_type, related_id)`.

**Aturan:** `dedupe_key` unik memastikan satu notifikasi per ambang/kategori/periode atau satu pengingat per item per hari. `related_id` tidak memakai FK agar data tidak hilang saat entitas sumber dihapus.

---

## 5. Enum & Nilai Referensi

| Kolom | Nilai | Arti |
| --- | --- | --- |
| `accounts.type` | `cash`, `bank`, `ewallet`, `credit_card` | Sumber dana |
| `categories.type` | `income`, `expense` | Kelompok pemasukan/pengeluaran |
| `transactions.type` | `income`, `expense`, `transfer` | Jenis pergerakan |
| `transactions.direction` | `in`, `out` | Arah dana terhadap akun |
| `transactions.source` | `manual`, `recurring_bill`, `debt_payment`, `debt_principal`, `adjustment` | Asal-usul baris |
| `savings_goals.status` | `active`, `achieved`, `cancelled` | Status target |
| `debts.type` | `debt`, `receivable` | Kewajiban / hak |
| `debts.status` | `unpaid`, `partial`, `paid` | Status pelunasan |
| `recurring_bills.frequency` | `daily`, `weekly`, `monthly`, `yearly` | Periode pengulangan |
| `recurring_bills.status` | `active`, `paused`, `stopped` | Status template |

---

## 6. Aturan Turunan & Integritas

### 6.1 Sumber kebenaran

Tidak ada tabel saldo ringkasan. Semua angka diturunkan dari `transactions` + `initial_balance` agar edit/hapus transaksi tidak pernah meninggalkan saldo basi.

### 6.2 Saldo akun

```
saldo(account) = initial_balance
               + SUM(amount WHERE direction = 'in'  AND deleted_at IS NULL)
               - SUM(amount WHERE direction = 'out' AND deleted_at IS NULL)
```

Kekayaan bersih = `SUM(saldo)` seluruh akun dengan `is_active = 1` (kartu kredit otomatis mengurangi karena saldonya negatif).

### 6.3 Arus kas periode

```
pemasukan    = SUM(amount) WHERE type = 'income'
pengeluaran  = SUM(amount) WHERE type = 'expense'
kas bersih   = pemasukan - pengeluaran
```

Transaksi `type = 'transfer'` selalu dikecualikan agar tidak dobel hitung.

### 6.4 Realisasi anggaran

```
realisasi(budget) = SUM(t.amount)
  FROM transactions t
  JOIN categories c ON c.id = t.category_id
  WHERE t.user_id = budget.user_id
    AND t.type = 'expense'
    AND t.deleted_at IS NULL
    AND (c.id = budget.category_id OR c.parent_id = budget.category_id)
    AND DATE_FORMAT(t.date, '%Y-%m') = budget.period
```

Persentase = `realisasi / amount`; notifikasi pada 80% dan 100%.

> Catatan portabilitas: query di atas adalah bentuk konseptual untuk MySQL. Implementasi memakai rentang `whereBetween('date', [$start, $end])` dari `App\Support\Period` agar berperilaku sama di SQLite (development) dan MySQL (produksi).

### 6.5 Operasi wajib atomik (database transaction)

| Operasi | Tabel terdampak |
| --- | --- |
| Transfer antar akun | 2 × `transactions` (satu `transfer_group_id`) |
| Pembayaran hutang/piutang | `debt_payments` + `transactions` + `debts.status` |
| Pencatatan pokok hutang ke saldo | `debts` + `transactions` |
| Generate tagihan berulang | `transactions` + `recurring_bills.next_run_date/last_generated_at` |
| Hapus target tabungan / hutang | induk + anak (cascade terkendali) |

### 6.6 Batasan lain

- Nominal: semua `amount`, `principal`, `target_amount` > 0 (`CHECK` diterapkan pada migration MySQL; di SQLite divalidasi lewat Form Request + service).
- Tanggal: `transactions.date` ≤ hari ini (`Asia/Jakarta`); `debts.due_date >= start_date`.
- Rentang laporan memakai `date` (DATE), bukan `created_at`, agar input mundur tetap masuk periode yang benar.
- `transactions.user_id` harus sama dengan `accounts.user_id` dan `categories.user_id` — divalidasi di Form Request + service, karena MySQL tidak bisa menegakkan aturan lintas tabel ini.

---

## 7. Strategi Index

| Kebutuhan | Index |
| --- | --- |
| Daftar transaksi per bulan | `transactions (user_id, date)` — utamakan `(user_id, deleted_at, date)` untuk filter soft delete |
| Laporan per tipe | `transactions (user_id, type, date)` |
| Saldo per akun | `transactions (account_id, date)` |
| Realisasi anggaran | `transactions (category_id, date)` |
| Pasangan transfer | `transactions (transfer_group_id)` |
| Guard generate tagihan | `UNIQUE (transactions.recurring_bill_id, date)` |
| Anggaran per periode | `UNIQUE (budgets.user_id, category_id, period)` |
| Jadwal scheduler | `recurring_bills (next_run_date, status)` |
| Notifikasi belum dibaca | `notifications (user_id, read_at, created_at)` |

Semua daftar memakai pagination; tidak ada query tanpa `user_id`.

---

## 8. Soft Delete, Arsip, dan Audit

| Entitas | Mekanisme | Alasan |
| --- | --- | --- |
| `transactions` | `deleted_at` | Ledger harus bisa dipulihkan & diaudit |
| `accounts` | `is_active = 0` | Saldo historis tetap valid |
| `categories` | `is_active = 0` | Relasi transaksi lama tetap utuh |
| `recurring_bills` | `status = stopped` | Riwayat generate tetap terbaca |
| `debts` / `savings_goals` | status khusus | Riwayat pelunasan/pencapaian tetap ada |
| `debt_payments`, `savings_contributions` | hard delete (cascade) | Tidak bermakna tanpa induk |

Tidak ada tabel audit log terpisah di V1; perubahan tercatat lewat `updated_at`.

---

## 9. Tabel Bawaan Framework (tidak didesain ulang)

| Tabel | Fungsi |
| --- | --- |
| `password_reset_tokens` | Reset password |
| `sessions` | Session login |
| `cache`, `cache_locks` | Cache (jika diaktifkan) |
| `jobs`, `job_batches`, `failed_jobs` | Queue untuk generate tagihan (opsional) |

---

## 10. Urutan Migration

Urutan wajib agar foreign key valid:

1. `users` (bawaan Laravel) + kolom `last_login_at`
2. `password_reset_tokens`, `sessions`
3. `accounts`
4. `categories`
5. `recurring_bills` (butuh `accounts`, `categories`)
6. `transactions` (butuh `accounts`, `categories`, `recurring_bills`)
7. `budgets`
8. `savings_goals`
9. `savings_contributions`
10. `debts` (butuh `transactions` untuk `principal_transaction_id`)
11. `debt_payments` (butuh `debts`, `transactions`)
12. `notifications`

---

## 11. Kesiapan Multi-User (V2)

- `user_id` sudah ada di semua tabel induk → tidak perlu migrasi besar.
- Tabel anak mengandalkan kepemilikan induk; jika V2 membutuhkan query lintas pemilik (mis. dompet bersama), cukup tambahkan `household_id`/`wallet_members` tanpa mengubah `transactions`.
- Semua index sudah berawalan `user_id` sehingga penambahan scope baru tetap selektif.

---

## 12. Keputusan Desain & Catatan Terbuka

| # | Keputusan | Alasan |
| --- | --- | --- |
| D-01 | Saldo tidak disimpan sebagai kolom | Menghindari saldo basi saat edit/hapus transaksi |
| D-02 | Transfer = 2 baris + `transfer_group_id` | Saldo per akun dihitung seragam untuk semua jenis transaksi |
| D-03 | `direction` disimpan eksplisit | Agregasi saldo sederhana, menghindari logika `CASE` berlapis |
| D-04 | Uang sebagai `BIGINT` rupiah | IDR tanpa sen; menghindari error pembulatan |
| D-05 | Tagihan berulang menyimpan `next_run_date` | Scheduler tidak perlu menghitung ulang seluruh riwayat; aman untuk catch-up |
| D-06 | Enum sebagai `VARCHAR` + validasi | Penambahan nilai tanpa `ALTER TABLE` |
| D-07 | Notifikasi tanpa FK ke entitas sumber | Entitas sumber bisa dihapus tanpa memutus riwayat notifikasi |

**Terbuka (perlu konfirmasi saat implementasi):**
1. Apakah pokok hutang/piutang default dicatat ke saldo akun, atau opsional per entri? (Saat ini: opsional via `principal_transaction_id`.)
2. Apakah `auto_create` tagihan berulang perlu opsi "konfirmasi dulu" untuk tagihan dengan nominal berubah (listrik/air)? (Saat ini: `amount = 0` + `auto_create = 0` sebagai workaround.)
