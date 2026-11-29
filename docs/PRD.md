# PRD — Saku: Manajemen Keuangan Pribadi

| Item | Keterangan |
| --- | --- |
| Nama produk (kerja) | **Saku** |
| Versi dokumen | 1.0 |
| Status | Draft — menunggu review |
| Tanggal | 29 November 2026 |
| Pemilik produk | Pemilik aplikasi (single owner) |
| Target rilis | V1 |
| Stack acuan | Laravel 12, Blade, Tailwind CSS, Alpine.js, Flowbite, MySQL, Vite |

> Dokumen ini adalah sumber kebenaran untuk **kebutuhan produk** V1. Desain data berada di `docs/ERD.md`, arsitektur di `docs/ARCHITECTURE.md`, dan pedoman UI di `docs/DESIGN_SYSTEM.md` (dokumen terpisah).

---

## 1. Visi & Tujuan Produk

### Visi Produk

**Saku** adalah aplikasi web manajemen keuangan pribadi yang membuat kondisi finansial seseorang bisa dipahami dalam hitungan detik. Fokusnya bukan sekadar mencatat angka, tetapi menjawab tiga pertanyaan yang paling sering muncul setiap bulan: *uang saya ke mana*, *apakah saya masih aman sampai akhir bulan*, dan *apa yang harus saya bayar atau tagih berikutnya*. Saku dirancang untuk dipakai sendiri, setiap hari, dengan alur pencatatan yang cepat (di bawah 15 detik per transaksi) sehingga kebiasaan mencatat tidak terasa sebagai beban.

### Tujuan Utama

| # | Tujuan | Indikator Keberhasilan |
| --- | --- | --- |
| 1 | Memudahkan pencatatan transaksi harian | Rata-rata waktu input 1 transaksi < 15 detik; minimal 90% transaksi bulan berjalan tercatat |
| 2 | Memberi gambaran kondisi keuangan real-time | Dashboard menampilkan saldo total, arus kas bulan berjalan, dan sisa anggaran dalam 1 layar, dimuat < 2 detik |
| 3 | Mengendalikan pengeluaran lewat anggaran | Tersedia alert saat pemakaian anggaran mencapai 80% dan 100%; selisih budget vs aktual terlihat per kategori |
| 4 | Mencegah pengeluaran terlewat | Semua tagihan berulang dan hutang/piutang memiliki status jatuh tempo yang jelas + pengingat |
| 5 | Mencapai target tabungan | Progres tiap target tabungan terlihat otomatis dari saldo yang dialokasikan dan estimasi tanggal tercapai |

### Value Proposition

- **Cepat dan tanpa friksi** — input transaksi 1 layar dengan nilai default cerdas (tanggal hari ini, akun terakhir dipakai, kategori terakhir dipakai).
- **Satu tempat untuk semua** — pemasukan, pengeluaran, transfer antar akun, anggaran, tabungan, hutang/piutang, dan tagihan berulang saling terhubung, bukan aplikasi terpisah-pisah.
- **Jujur soal uang** — angka yang ditampilkan selalu konsisten: saldo akun, arus kas, dan kekayaan bersih dihitung dari sumber data yang sama (single source of truth).
- **Ringan dan privat** — aplikasi web server-side sederhana, data milik sendiri di database sendiri, tanpa iklan dan tanpa integrasi pihak ketiga yang tidak perlu.

---

## 2. User Persona

> Catatan: V1 ditujukan untuk **pemakaian pribadi (single owner)**. Persona 2 bersifat sekunder dan menjadi acuan bila akses dibuka untuk orang lain di masa depan.

### Persona 1: Pemilik Aplikasi (pengguna utama)

- **Usia/Pekerjaan:** 22–32 tahun, pekerja/karyawan dengan penghasilan bulanan tetap, sekaligus pengguna pertama aplikasi.
- **Level Teknis:** Menengah — nyaman dengan web app, form, dan grafik; tidak ingin mengurus instalasi rumit.
- **Tujuan:** Tahu persis ke mana uangnya pergi, bisa menabung dengan target jelas, dan tidak pernah lupa membayar tagihan atau menagih utang.
- **Pain Points:**
  - Pencatatan manual di spreadsheet terasa lambat dan cepat ditinggalkan.
  - Sering tidak sadar uang habis di kategori apa.
  - Lupa tanggal jatuh tempo tagihan (listrik, internet, langganan) dan lupa utang/piutang ke teman.
  - Aplikasi keuangan yang ada terlalu ramai fitur atau memaksa integrasi bank.
- **Motivasi:** Butuh satu kebiasaan kecil setiap hari yang memberi rasa aman dan kendali atas keuangan.

### Persona 2: Pengguna Pendamping (target sekunder, opsional)

- **Usia/Pekerjaan:** 22–35 tahun, pasangan atau anggota keluarga yang membantu mengelola keuangan rumah tangga.
- **Level Teknis:** Pemula — hanya butuh melihat ringkasan dan menambah transaksi.
- **Tujuan:** Melihat kondisi keuangan bersama dan mencatat pengeluaran tanpa harus memahami istilah teknis.
- **Pain Points:** Tidak paham laporan yang rumit; sulit membedakan mana uang pribadi dan mana uang bersama.
- **Motivasi:** Ingin transparansi keuangan tanpa harus bertanya setiap hari.
- **Implikasi V1:** Belum diimplementasikan (lihat Bagian 6 — Out of Scope). Namun desain data tetap menyimpan `user_id` pada setiap entitas agar pembukaan akses multi-user tidak memerlukan migrasi besar.

---

## 3. User Stories

### Modul 1: Autentikasi & Akun

- **US-01** Sebagai pemilik, saya ingin login dengan email dan password, agar data keuangan hanya bisa diakses oleh saya.
- **US-02** Sebagai pemilik, saya ingin mengganti password dan mengakhiri sesi di perangkat lain, agar akun tetap aman jika perangkat dipinjam orang lain.
- **US-03** Sebagai pemilik, saya ingin mereset password lewat email, agar tetap bisa masuk jika lupa password.

### Modul 2: Akun/Dompet

- **US-04** Sebagai pemilik, saya ingin mendaftarkan beberapa akun (tunai, rekening bank, e-wallet), agar saldo tiap sumber dana terpantau terpisah.
- **US-05** Sebagai pemilik, saya ingin melihat total kekayaan bersih dari semua akun, agar tahu posisi keuangan keseluruhan.
- **US-06** Sebagai pemilik, saya ingin melakukan transfer antar akun, agar perpindahan dana tercatat tanpa mengubah total kekayaan.

### Modul 3: Transaksi & Kategori

- **US-07** Sebagai pemilik, saya ingin mencatat pengeluaran dengan kategori, agar tahu uang habis untuk apa.
- **US-08** Sebagai pemilik, saya ingin mencatat pemasukan dari gaji maupun sumber lain, agar arus kas masuk terdokumentasi.
- **US-09** Sebagai pemilik, saya ingin mengedit dan menghapus transaksi yang salah input, agar laporan tetap akurat.
- **US-10** Sebagai pemilik, saya ingin mencari dan memfilter transaksi berdasarkan tanggal, kategori, akun, dan kata kunci, agar mudah menelusuri transaksi tertentu.
- **US-11** Sebagai pemilik, saya ingin membuat kategori dan subkategori sendiri, agar struktur pencatatan sesuai kebiasaan saya.

### Modul 4: Anggaran & Tabungan

- **US-12** Sebagai pemilik, saya ingin menetapkan anggaran bulanan per kategori, agar pengeluaran terkendali.
- **US-13** Sebagai pemilik, saya ingin mendapat peringatan saat anggaran hampir habis atau terlampaui, agar bisa menahan diri sebelum kebablasan.
- **US-14** Sebagai pemilik, saya ingin membuat target tabungan dengan nominal dan tenggat, agar punya tujuan menabung yang terukur.

### Modul 5: Hutang, Piutang & Tagihan Berulang

- **US-15** Sebagai pemilik, saya ingin mencatat hutang dan piutang beserta jatuh temponya, agar tidak lupa membayar atau menagih.
- **US-16** Sebagai pemilik, saya ingin mencatat pembayaran sebagian, agar status hutang/piutang selalu mencerminkan sisa yang sebenarnya.
- **US-17** Sebagai pemilik, saya ingin mendaftarkan tagihan berulang (langganan, listrik, internet), agar transaksinya tercatat otomatis dan saya diingatkan sebelum jatuh tempo.

### Modul 6: Laporan

- **US-18** Sebagai pemilik, saya ingin melihat laporan dan grafik pemasukan vs pengeluaran per periode, agar bisa mengevaluasi kebiasaan belanja.
- **US-19** Sebagai pemilik, saya ingin mengekspor data transaksi ke CSV, agar bisa diolah lebih lanjut atau dijadikan cadangan.

*(Total: 19 user stories)*

---

## 4. Functional Requirements

Kode prioritas: **M** = Must (wajib V1), **S** = Should (V1 jika waktu memungkinkan), **C** = Could (opsional).

### Modul A: Autentikasi

**FR-01: Login Pengguna** — Prioritas: **M**
- **Input:** Email, password, opsi "ingat saya".
- **Proses:** Verifikasi kredensial, regenerasi session, catat waktu login terakhir.
- **Output:** Masuk ke dashboard; pesan error yang jelas jika gagal.
- **Aturan Bisnis:**
  - Email harus terdaftar; pesan error tidak membocorkan mana yang salah (email atau password).
  - Maksimal 5 percobaan gagal per 15 menit per email+IP, setelah itu ditolak sementara (rate limit).
  - Session kedaluwarsa otomatis setelah 120 menit tidak aktif.

**FR-02: Manajemen Password & Sesi** — Prioritas: **M**
- **Input:** Password lama, password baru, konfirmasi; daftar sesi aktif.
- **Proses:** Verifikasi password lama, hash password baru, invalidasi sesi lain.
- **Output:** Notifikasi berhasil; semua perangkat lain harus login ulang.
- **Aturan Bisnis:** Minimal 8 karakter; harus berbeda dari password lama; reset password via email memakai token sekali pakai dengan masa berlaku 60 menit.

**FR-03: Pembatasan Akses Data per Pengguna** — Prioritas: **M**
- **Input:** Setiap request ke resource (transaksi, akun, anggaran, dst.).
- **Proses:** Scope query berdasarkan `user_id` pemilik data; policy menolak akses lintas pengguna.
- **Output:** Data hanya milik pemilik; request tidak sah menghasilkan 403/404.
- **Aturan Bisnis:** Tidak ada endpoint yang mengembalikan data tanpa filter `user_id`; ID yang bukan milik pengguna diperlakukan sebagai tidak ditemukan.

### Modul B: Akun/Dompet

**FR-04: Kelola Akun/Dompet** — Prioritas: **M**
- **Input:** Nama akun, tipe (tunai, bank, e-wallet, kartu kredit), saldo awal, warna/ikon, status aktif.
- **Proses:** Simpan akun; hitung saldo berjalan dari saldo awal + seluruh transaksi terkait.
- **Output:** Daftar akun dengan saldo terkini dan total kekayaan bersih.
- **Aturan Bisnis:**
  - Nama akun unik per pengguna.
  - Akun yang sudah memiliki transaksi tidak boleh dihapus, hanya dinonaktifkan (soft archive).
  - Saldo akun bertipe kartu kredit ditampilkan sebagai nilai negatif (kewajiban).
  - Perubahan saldo awal hanya boleh dilakukan lewat penyesuaian yang tercatat, bukan edit diam-diam.

**FR-05: Transfer Antar Akun** — Prioritas: **M**
- **Input:** Akun asal, akun tujuan, nominal, tanggal, catatan.
- **Proses:** Buat sepasang entri (keluar dari akun asal, masuk ke akun tujuan) yang terhubung dalam satu grup transfer.
- **Output:** Dua baris transaksi yang tampil sebagai satu aktivitas transfer.
- **Aturan Bisnis:** Akun asal ≠ akun tujuan; nominal > 0; transfer tidak dihitung sebagai pemasukan/pengeluaran pada laporan arus kas, sehingga total kekayaan bersih tidak berubah.

### Modul C: Transaksi & Kategori

**FR-06: Catat Pengeluaran** — Prioritas: **M**
- **Input:** Nominal, tanggal, akun, kategori (dan subkategori opsional), catatan, penanda "sudah dibayar".
- **Proses:** Validasi, simpan transaksi bertipe `expense`, kurangi saldo akun terkait.
- **Output:** Transaksi tersimpan; saldo akun, ringkasan bulanan, dan realisasi anggaran ikut terbarui.
- **Aturan Bisnis:**
  - Nominal wajib > 0 dan disimpan sebagai bilangan bulat rupiah (tanpa desimal).
  - Tanggal tidak boleh lebih dari hari ini (timezone `Asia/Jakarta`).
  - Kategori wajib bertipe `expense`; nominal ditampilkan format `Rp1.234.567`.

**FR-07: Catat Pemasukan** — Prioritas: **M**
- **Input:** Nominal, tanggal, akun tujuan, kategori/sumber pemasukan (gaji, bonus, bunga, lain-lain), catatan.
- **Proses:** Validasi, simpan transaksi bertipe `income`, tambah saldo akun terkait.
- **Output:** Transaksi tersimpan dan masuk ke total pemasukan periode.
- **Aturan Bisnis:** Kategori wajib bertipe `income`; pemasukan tidak boleh mengurangi saldo akun mana pun.

**FR-08: Edit & Hapus Transaksi** — Prioritas: **M**
- **Input:** ID transaksi dan data baru.
- **Proses:** Validasi ulang, simpan perubahan, hitung ulang saldo terdampak; hapus memakai soft delete.
- **Output:** Data terbarui/kembali seperti semula; riwayat tetap konsisten.
- **Aturan Bisnis:**
  - Transaksi hasil pembayaran hutang/piutang atau hasil generate tagihan berulang hanya bisa diubah lewat modul asalnya.
  - Menghapus transfer menghapus kedua sisinya.
  - Soft delete wajib agar laporan historis bisa diaudit dan data bisa dipulihkan.

**FR-09: Pencarian & Filter Transaksi** — Prioritas: **M**
- **Input:** Rentang tanggal, tipe, akun, kategori, kata kunci catatan, nominal minimum/maksimum.
- **Proses:** Query ber-indeks dengan pagination.
- **Output:** Daftar transaksi terfilter + subtotal per tipe untuk hasil filter.
- **Aturan Bisnis:** Default menampilkan bulan berjalan; 20 data per halaman; filter tersimpan di query string agar bisa di-bookmark.

**FR-10: Kelola Kategori & Subkategori** — Prioritas: **M**
- **Input:** Nama, tipe (`income`/`expense`), induk kategori (opsional), ikon, warna, urutan.
- **Proses:** Simpan kategori; sediakan daftar kategori bawaan saat pertama kali digunakan.
- **Output:** Kategori siap dipakai pada form transaksi dan anggaran.
- **Aturan Bisnis:**
  - Nama unik per pengguna per tipe.
  - Kategori yang sudah dipakai transaksi tidak bisa dihapus, hanya dinonaktifkan.
  - Subkategori tidak boleh memiliki subkategori lagi (maksimal 2 level).

### Modul D: Anggaran & Tabungan

**FR-11: Anggaran Bulanan** — Prioritas: **M**
- **Input:** Periode (bulan/tahun), kategori, nominal anggaran.
- **Proses:** Simpan anggaran; hitung realisasi dari total pengeluaran kategori tersebut pada periode yang sama.
- **Output:** Tabel anggaran berisi nominal, terpakai, sisa, dan persentase pemakaian.
- **Aturan Bisnis:**
  - Satu kategori hanya punya satu anggaran per periode (unik per `user_id` + `category_id` + periode).
  - Total anggaran boleh melebihi total pemasukan, tetapi sistem menampilkan peringatan.
  - Anggaran dapat disalin dari bulan sebelumnya.

**FR-12: Peringatan Anggaran** — Prioritas: **S**
- **Input:** Data realisasi anggaran.
- **Proses:** Bandingkan persentase pemakaian terhadap ambang batas setelah transaksi disimpan.
- **Output:** Badge/notifikasi in-app pada dashboard dan halaman anggaran.
- **Aturan Bisnis:** Notifikasi muncul pada 80% (hampir habis) dan 100% (terlampaui), maksimal satu kali per ambang per bulan per kategori agar tidak spam.

**FR-13: Target Tabungan** — Prioritas: **S**
- **Input:** Nama target, nominal target, tenggat (opsional), akun sumber, nominal alokasi per periode.
- **Proses:** Hitung progres dari kontribusi yang dicatat; proyeksikan estimasi tanggal tercapai.
- **Output:** Kartu progres per target (persentase, terkumpul, sisa, estimasi tercapai).
- **Aturan Bisnis:**
  - Kontribusi tabungan dicatat sebagai alokasi, bukan pengeluaran, sehingga tidak mengurangi kekayaan bersih.
  - Target yang tercapai ditandai otomatis dan tetap tersimpan sebagai riwayat.

### Modul E: Hutang, Piutang & Tagihan Berulang

**FR-14: Kelola Hutang** — Prioritas: **M**
- **Input:** Nama kreditur, nominal pokok, tanggal pinjam, jatuh tempo, catatan, akun sumber dana.
- **Proses:** Simpan hutang dengan status awal `belum_lunas`.
- **Output:** Daftar hutang dengan sisa, status, dan penanda jatuh tempo.
- **Aturan Bisnis:** Nominal > 0; jatuh tempo tidak boleh sebelum tanggal pinjam; status: `belum_lunas`, `sebagian`, `lunas`.

**FR-15: Pembayaran Hutang/Piutang** — Prioritas: **M**
- **Input:** ID hutang/piutang, nominal pembayaran, tanggal, akun.
- **Proses:** Simpan pembayaran, hitung sisa, perbarui status, dan buat transaksi terkait secara otomatis.
- **Output:** Sisa dan status terbarui; transaksi pengeluaran (untuk hutang) atau pemasukan (untuk piutang) muncul di riwayat.
- **Aturan Bisnis:**
  - Total pembayaran tidak boleh melebihi sisa kewajiban; pembayaran sebagian diperbolehkan.
  - Pembayaran dan transaksi terkait dibuat dalam satu database transaction (atomik).
  - Menghapus pembayaran mengembalikan status dan sisa ke kondisi sebelumnya.

**FR-16: Kelola Piutang** — Prioritas: **M**
- **Input:** Nama peminjam, nominal, tanggal dipinjamkan, jatuh tempo, catatan, akun sumber.
- **Proses:** Sama seperti hutang, tetapi arah dana keluar saat dipinjamkan dan masuk saat dibayar.
- **Output:** Daftar piutang dengan sisa, status, dan umur piutang.
- **Aturan Bisnis:** Konsisten dengan FR-15; piutang lewat jatuh tempo ditandai `terlambat` dengan warna berbeda.

**FR-17: Tagihan Berulang** — Prioritas: **M**
- **Input:** Nama tagihan, nominal, frekuensi (harian/mingguan/bulanan/tahunan), tanggal mulai, akun, kategori, tanggal jatuh tempo, status aktif.
- **Proses:** Scheduler harian membuat transaksi dari template saat jatuh tempo; catat tanggal eksekusi terakhir agar tidak duplikat.
- **Output:** Transaksi otomatis + daftar tagihan "akan datang", "jatuh tempo hari ini", dan "terlewat".
- **Aturan Bisnis:**
  - Idempoten: satu template hanya menghasilkan satu transaksi per periode jatuh tempo.
  - Tagihan bisa dijeda (`paused`) atau dihentikan tanpa menghapus riwayat.
  - Tanggal eksekusi mengikuti `Asia/Jakarta`; jika scheduler terlewat, transaksi dibuat saat proses berikutnya berjalan (catch-up) dan ditandai sebagai hasil generate.

**FR-18: Pengingat Jatuh Tempo** — Prioritas: **S**
- **Input:** Data hutang, piutang, dan tagihan berulang.
- **Proses:** Kumpulkan item dengan jatuh tempo ≤ 7 hari ke depan atau sudah terlambat.
- **Output:** Panel "Perlu perhatian" di dashboard + daftar notifikasi in-app.
- **Aturan Bisnis:** Reminder ditampilkan pada H-3, H-1, hari-H, dan setiap kali terlambat (maksimal 1 kali per hari per item).

### Modul F: Dashboard & Laporan

**FR-19: Dashboard Ringkasan** — Prioritas: **M**
- **Input:** Data transaksi, saldo akun, anggaran, tagihan.
- **Proses:** Agregasi untuk periode bulan berjalan.
- **Output:** Kartu total saldo, pemasukan bulan ini, pengeluaran bulan ini, arus kas bersih, grafik tren 6 bulan terakhir, top 5 kategori pengeluaran, sisa anggaran, dan panel "Perlu perhatian".
- **Aturan Bisnis:** Semua angka dihitung dari sumber data yang sama; tidak ada data transfer yang dihitung ganda; halaman dimuat < 2 detik untuk 5.000 transaksi.

**FR-20: Laporan & Grafik per Periode** — Prioritas: **M**
- **Input:** Rentang tanggal, tipe laporan (arus kas, per kategori, per akun, tren bulanan).
- **Proses:** Agregasi dan pengelompokan sesuai dimensi laporan.
- **Output:** Tabel + grafik (donut komposisi kategori, bar pemasukan vs pengeluaran, line tren), ringkasan total, dan perbandingan dengan periode sebelumnya.
- **Aturan Bisnis:** Periode default = bulan berjalan; perbandingan periode hanya ditampilkan jika periode pembanding lengkap; angka pada grafik harus sama dengan angka pada tabel.

**FR-21: Ekspor & Cadangan Data** — Prioritas: **C**
- **Input:** Filter periode dan tipe data.
- **Proses:** Stream hasil query ke berkas CSV; sediakan unduhan cadangan database milik pengguna.
- **Output:** Berkas CSV terunduh dengan header kolom yang jelas.
- **Aturan Bisnis:** Ekspor mengikuti filter yang aktif; format tanggal `YYYY-MM-DD`; nominal berupa angka tanpa pemisah ribuan agar mudah diolah.

### Modul G: Penyesuaian Saldo

**FR-22: Penyesuaian Saldo Akun** — Prioritas: **S**
- **Input:** Akun, saldo nyata menurut pengguna, tanggal, catatan (opsional).
- **Proses:** Hitung selisih antara saldo nyata dan saldo sistem, lalu buat **satu** transaksi penyesuaian sebesar selisih tersebut.
- **Output:** Saldo akun menjadi sama dengan saldo nyata; transaksi penyesuaian tampil di riwayat dengan label "Penyesuaian".
- **Aturan Bisnis:**
  - Hanya `initial_balance` dan transaksi yang menentukan saldo; `initial_balance` **tidak boleh** diubah lewat fitur ini.
  - Arah transaksi mengikuti tanda selisih: saldo nyata lebih besar → `income`, lebih kecil → `expense`; `source = adjustment`.
  - Bila selisih 0, tidak ada transaksi yang dibuat dan sistem menampilkan info "Saldo sudah sesuai".
  - Penyesuaian tidak dihitung sebagai pemasukan/pengeluaran riil pada laporan arus kas; nilainya dipisahkan sebagai "Penyesuaian" agar laporan tetap jujur.
  - Transaksi penyesuaian tidak dapat diedit; kesalahan dikoreksi dengan penyesuaian baru.

---

## 5. Non-Functional Requirements

### Performa
- Waktu muat halaman (server-side render) < 2 detik pada koneksi 4G untuk 5.000 transaksi.
- Query halaman daftar/laporan < 300 ms (p95) di lingkungan produksi kecil (2 vCPU / 2 GB RAM).
- Dashboard menggunakan eager loading dan agregasi di level database; tidak boleh ada N+1 query.
- Pagination wajib untuk seluruh daftar data (default 20 baris).

### Keamanan
- Password di-hash dengan bcrypt/argon2 (default Laravel); tidak ada password plain text di log.
- HTTPS wajib di produksi; cookie session `Secure`, `HttpOnly`, `SameSite=Lax`.
- CSRF token pada seluruh form dan request mutasi.
- Otorisasi per resource berbasis `user_id` + policy; IDOR harus tertutup.
- Rate limit login (5 percobaan/15 menit) dan throttle pada endpoint ekspor.
- Seluruh input divalidasi di server melalui Form Request; output di-escape oleh Blade.
- Tidak ada kredensial/secret di repository; konfigurasi lewat `.env`.
- Backup database otomatis harian dengan retensi 14 hari.

### Keandalan & Konsistensi Data
- Operasi multi-tabel (transfer, pembayaran hutang, generate tagihan) dibungkus database transaction.
- Perhitungan saldo tidak boleh menyimpang: saldo tersimpan sebagai cache yang dapat dihitung ulang dari ledger, dan tersedia perintah rekonsiliasi.
- Soft delete untuk transaksi keuangan agar audit trail terjaga.
- Migration bersifat aditif dan aman dijalankan pada data yang sudah ada.

### Usability & Aksesibilitas
- Responsif penuh pada lebar 360 px, 768 px, dan 1280 px ke atas.
- Dark mode dan light mode mengikuti preferensi sistem, dapat diubah manual.
- Bahasa antarmuka: Bahasa Indonesia; format mata uang `Rp1.234.567`; format tanggal `29 Nov 2026`.
- Navigasi utama dapat diakses dengan keyboard; semua input memiliki label; kontras teks memenuhi WCAG AA.
- Setiap halaman memiliki state: loading, kosong (empty state dengan ajakan aksi), sukses, dan error.
- Aksi destruktif (hapus) wajib memakai konfirmasi.
- Target Lighthouse: Performance ≥ 90, Accessibility ≥ 90 pada halaman utama.

### Kompatibilitas
- Browser: 2 versi terakhir Chrome, Firefox, Safari, Edge; serta browser mobile Android/iOS terkini.
- JavaScript progresif: fungsi inti (catat transaksi, filter) tetap berjalan tanpa JS; Alpine.js hanya untuk interaksi tambahan.

### Maintainability
- Mengikuti konvensi Laravel: Form Request untuk validasi, policy untuk otorisasi, service/action untuk logika yang dipakai berulang.
- Tidak menambahkan framework SPA (React/Vue) pada V1.
- Cakupan test: minimal seluruh alur kritis (auth, CRUD transaksi, transfer, pembayaran hutang, generate tagihan) memiliki feature test.

---

## 6. Out of Scope & Dependensi

### Out of Scope (tidak dikerjakan di V1)
- **Multi-user & berbagi dompet keluarga** — ditunda ke V2; skema data sudah menyiapkan `user_id` agar mudah diperluas.
- **Integrasi bank / open banking / scraping rekening** — di luar cakupan; V1 murni input manual.
- **Aplikasi mobile native (Android/iOS)** — web responsif sudah cukup.
- **Scan struk / OCR** — ditunda ke V2.
- **Multi-currency dan kurs** — V1 hanya IDR.
- **Pelacakan investasi (saham, reksa dana, kripto) dan perhitungan pajak** — di luar cakupan.
- **AI financial advisor / rekomendasi otomatis** — di luar cakupan.
- **Import mutasi rekening (CSV/OFX) dengan pemetaan kategori otomatis** — ditunda ke V2.
- **Notifikasi push, WhatsApp, atau SMS** — V1 hanya notifikasi in-app (email opsional untuk reset password).
- **Mode offline / PWA dengan sinkronisasi** — tidak dikerjakan.
- **Audit log lengkap & multi-role permission** — tidak diperlukan untuk single owner.

### Dependensi
| Dependensi | Kegunaan |
| --- | --- |
| Laravel 12 (PHP 8.2+) | Framework utama, routing, ORM, migration, scheduler, queue |
| Blade + Laravel Breeze | Rendering server-side dan scaffolding autentikasi |
| Tailwind CSS + Flowbite | Design system dan komponen UI |
| Alpine.js | Interaksi ringan (modal, dropdown, form dinamis) |
| MySQL 8 | Basis data utama (transaksi keuangan, mendukung transaction & index) |
| Vite | Bundling asset frontend |
| Chart.js | Grafik dashboard dan laporan (dipilih karena ringan dan tanpa dependensi berat) |
| Laravel Scheduler + cron | Eksekusi tagihan berulang dan pengingat jatuh tempo |
| SMTP provider | Pengiriman email reset password |

Catatan: ketersediaan paket wajib diverifikasi di `composer.json`/`package.json`. Jangan menambahkan dependensi baru tanpa memeriksa apakah fitur bawaan Laravel sudah mencukupi.

### Asumsi
- Aplikasi dipakai oleh satu orang (pemilik) dan dijalankan pada server/VPS kecil dengan akses internet stabil.
- Pengguna memiliki email aktif untuk reset password.
- Seluruh transaksi dimasukkan manual; tidak ada data dari bank.
- Mata uang tunggal (IDR) dan zona waktu `Asia/Jakarta`.
- Cron server aktif sehingga scheduler Laravel berjalan minimal sekali sehari.
- Nominal rupiah tidak memerlukan pecahan sen.

### Risiko & Mitigasi
| Risiko | Dampak | Mitigasi |
| --- | --- | --- |
| Pengguna berhenti mencatat karena alur terlalu panjang | Data tidak lengkap, aplikasi ditinggalkan | Form cepat 1 layar, nilai default cerdas, target < 15 detik per transaksi |
| Saldo tidak cocok akibat edit/hapus transaksi | Kepercayaan pada angka hilang | Perhitungan ulang saldo, soft delete, halaman penyesuaian & rekonsiliasi |
| Scheduler tidak berjalan di hosting | Tagihan berulang tidak tercatat | Catch-up saat proses berikutnya + indikator status scheduler di halaman pengaturan |
| Kebocoran data keuangan pribadi | Risiko privasi tinggi | Otorisasi berlapis, HTTPS, rate limit, backup terenkripsi, tanpa integrasi pihak ketiga |

---

## Lampiran — Ringkasan Prioritas & Urutan Rilis

| Fase | Fokus | FR terkait |
| --- | --- | --- |
| Fase 1 — Fondasi | Auth, data master, input transaksi | FR-01 s.d. FR-10 |
| Fase 2 — Kendali | Anggaran, dashboard, laporan | FR-11, FR-19, FR-20 |
| Fase 3 — Kewajiban | Hutang, piutang, tagihan berulang | FR-14 s.d. FR-17 |
| Fase 4 — Penyempurnaan | Peringatan, tabungan, reminder, ekspor, penyesuaian saldo | FR-12, FR-13, FR-18, FR-21, FR-22 |

**Definisi Selesai V1:** seluruh FR berprioritas **M** berfungsi, alur kritis memiliki test otomatis yang lulus, halaman responsif pada 3 breakpoint, dan tidak ada data yang bisa diakses lintas pengguna.
