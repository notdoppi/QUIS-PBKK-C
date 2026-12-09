<<<<<<< HEAD
# Laporan Quis Aplikasi TIKETIN — Online Ticket Booking & Management System
| Anggota Kelompok | NRP |
| --- | --- | 
| Erlangga Rizqi Dwi Raswanto | 5025241179 |
| Dwinanda Rakhish Baley | 5025241198 |
| Mirza Rifai Dhiaurrahman | 5025241205 |

## 1. Deskripsi & Tujuan Aplikasi

**TIKETIN** adalah platform web yang memodernisasi proses pemesanan dan pengelolaan tiket acara (seminar & workshop, konser & pertunjukan, kegiatan pendidikan, festival & pameran, hingga kegiatan komunitas).

### Tujuan Utama
- Mempermudah pelanggan mencari acara, melihat ketersediaan kuota secara real-time, memesan tiket, membayar secara online, dan memperoleh **E-Ticket ber-QR Code**.
- Mencegah terjadinya *overselling* melalui mekanisme **reservasi stok atomik** dan batas waktu pembayaran otomatis (15 menit).
- Menyediakan **Management Portal** terintegrasi bagi pengelola (Super Admin, Event Organizer, dan Ticket Officer) untuk mengelola acara, kategori tiket, transaksi, pembayaran, peserta, validasi check-in QR, serta laporan **PDF & Excel**.
- Mencegah penggunaan tiket ganda melalui validasi **QR Code token acak terenkripsi** secara atomik di sisi server.

---

## 2. Technology Stack

| Komponen | Teknologi |
|----------|-----------|
| **Backend Framework** | CodeIgniter 4 (v4.7.7) |
| **Bahasa Pemrograman** | PHP 8.2+ (diuji pada PHP 8.3.37) |
| **Database** | MySQL 8 / MariaDB (InnoDB, UTF8MB4) |
| **Frontend & UI** | HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons |
| **Design System** | Primary `#123B72`, Secondary `#2563EB`, Accent `#F59E0B`, Background `#F1F5F9`, Font Inter & Poppins |
| **Visualisasi & Tabel** | Chart.js 4, DataTables (Bootstrap 5) |
| **QR Code Generator & Scanner** | `chillerlan/php-qrcode` (server-side PNG) & `html5-qrcode` (live camera scanner) |
| **Ekspor Laporan & E-Ticket** | `dompdf/dompdf` (PDF) & `phpoffice/phpspreadsheet` (Excel `.xlsx`) |
| **Automated Testing** | PHPUnit 10.5 |

---

## 3. Arsitektur Sistem & Struktur Proyek

Aplikasi menerapkan pola **MVC (Model–View–Controller)** CodeIgniter 4 yang diperkuat dengan **Service Layer** untuk memisahkan logika bisnis kritikal (booking, pembayaran, penerbitan tiket, validasi QR, dan pelaporan) serta **RBAC Filters** untuk keamanan akses.

```text
CLIENT LAYER          : Browser (Customer | Super Admin | Event Organizer | Ticket Officer)
                              │
PRESENTATION LAYER    : HTML5 | CSS3 | Bootstrap 5 | JavaScript | Chart.js | DataTables
                              │
APPLICATION LAYER     : CodeIgniter 4
  (MVC + Services)      ├── Filters     (AuthFilter, RoleFilter, CSRF, SecureHeaders)
                        ├── Controllers (13 Controller modular)
                        ├── Services    (BookingService, PaymentService, TicketService,
                        │                QRCodeService, ReportService, ActivityLogService)
                        └── Models      (14 Model relasional + Soft Deletes)
                              │
DATA LAYER            : MySQL 8 / MariaDB (Database Transaction + Row-Level Locking)
```

### Struktur Direktori Utama
```text
quis/
├── app/
│   ├── Config/             # App.php, Database.php, Filters.php, Routes.php, Security.php
│   ├── Controllers/        # Home, Auth, Dashboard, Event, Ticket, Booking, Payment,
│   │                       # ETicket, Validation, User, Category, Report, Setting
│   ├── Database/
│   │   ├── Migrations/     # 2026-12-01-000001_CreateTiketinSchema.php (14 tabel)
│   │   └── Seeds/          # TiketinSeeder.php (4 role, 6 acara, tiket, transaksi & log)
│   ├── Filters/            # AuthFilter.php, RoleFilter.php
│   ├── Helpers/            # tiketin_helper.php (rupiah, indo_date, status_badge, dll.)
│   ├── Models/             # 14 Model untuk seluruh tabel database
│   ├── Services/           # BookingService, PaymentService, TicketService,
│   │                       # QRCodeService, ReportService, ActivityLogService
│   └── Views/
│       ├── layouts/        # main.php (Customer/Publik), admin.php (Management Portal)
│       ├── home/           # Landing Page simple & catchy
│       ├── auth/           # Login (dengan quick-fill demo), Register, Forgot/Reset Password
│       ├── events/         # Katalog acara & Detail acara + kalkulator harga live
│       ├── customer/       # Dashboard, Bookings, Payment Checkout, E-Tickets + PDF, Profile
│       ├── admin/          # Dashboard Chart.js, Events, Tickets, Categories, Bookings,
│       │                   # Payments + Webhook Logs, E-Tickets/Peserta, QR Check-in,
│       │                   # Reports (PDF/Excel), Users, Settings & Audit Logs
│       └── reports/        # Template cetak laporan PDF (Dompdf)
├── database/
│   └── tiketin.sql         # SQL Dump siap impor (struktur + data demo)
├── public/
│   ├── assets/css/         # tiketin.css (Design System PRD)
│   └── uploads/            # posters/ (6 poster acara), proofs/, .htaccess anti-eksekusi
├── tests/feature/
│   └── TiketinCoreTest.php # Pengujian otomatis PHPUnit (4 skenario, 30 assertions)
├── env                     # Template environment (salin menjadi .env)
└── composer.json
```

---

## 4. Perancangan Database (14 Tabel Relasional)

| No | Nama Tabel | Fungsi |
|----|------------|--------|
| 1 | `roles` | Master hak akses (`super_admin`, `event_organizer`, `ticket_officer`, `customer`) |
| 2 | `users` | Data pengguna, hash password bcrypt, status aktif/nonaktif, token reset password |
| 3 | `event_categories` | Kategori acara (Seminar & Workshop, Konser, Pendidikan, Festival, Komunitas) |
| 4 | `events` | Data acara, jadwal, venue, poster, status publikasi (`draft`/`published`/`archived`) |
| 5 | `ticket_categories` | Jenis tiket (Early Bird/Regular/VIP), harga, `quota`, `reserved_qty`, `sold_qty`, batas order |
| 6 | `bookings` | Transaksi pemesanan, kode booking unik, kalkulasi biaya, status, batas `expired_at` |
| 7 | `booking_items` | Detail item tiket beserta *price snapshot* saat transaksi dibuat |
| 8 | `payments` | Data pembayaran, metode, referensi unik, status, bukti bayar, `paid_at` |
| 9 | `e_tickets` | Tiket elektronik per peserta dengan `ticket_code` & `qr_token` kriptografis unik |
| 10 | `check_ins` | Riwayat pemindaian dan validasi kehadiran oleh petugas |
| 11 | `payment_logs` | Audit log notifikasi webhook payment gateway (validasi signature & idempotency) |
| 12 | `activity_logs` | Audit trail aktivitas penting pengguna & admin |
| 13 | `event_officers` | Relasi penugasan Ticket Officer terhadap acara tertentu |
| 14 | `app_settings` | Konfigurasi sistem (nama platform, biaya admin default, batas waktu booking) |

### Aturan Integritas & Perhitungan Stok
- **Rumus Stok Real-Time:** `Available = Quota − Reserved Qty − Sold Qty`
- **Pencegahan Overselling:** Saat booking dibuat, sistem mengunci baris `ticket_categories` dengan `SELECT ... FOR UPDATE` dalam transaksi database, lalu memindahkan kuantitas ke `reserved_qty`.
- **Auto-Release Stok:** Booking `Pending` yang melewati `expired_at` (default 15 menit) atau dibatalkan otomatis diubah ke `Expired`/`Cancelled` dan `reserved_qty` dikembalikan.
- **Konversi Pembayaran Lunas:** Saat pembayaran terverifikasi (`Paid`), stok berpindah atomik dari `reserved_qty` ke `sold_qty` dan E-Ticket + QR Code langsung diterbitkan.

---

## 5. Hak Akses Pengguna (RBAC)

| Modul / Fitur | Super Admin | Event Organizer | Ticket Officer | Customer |
|---------------|:-----------:|:---------------:|:--------------:|:--------:|
| Landing Page & Katalog Acara | Ya | Ya | Ya | Ya |
| Dashboard Analitik | Semua Acara | Acara Miliknya | — | Riwayat Sendiri |
| Kelola Pengguna & Kategori Acara | Ya | Tidak | Tidak | Tidak |
| Kelola Acara & Kategori Tiket | Semua Acara | Acara Miliknya | Tidak | Tidak |
| Pemesanan & Pembayaran Tiket | Ya | Lihat Acara Miliknya | Tidak | Ya |
| Verifikasi Pembayaran & Refund | Semua Acara | Acara Miliknya | Tidak | Tidak |
| Validasi QR Check-in | Semua Acara | Acara Miliknya | Acara Ditugaskan | Tidak |
| Laporan PDF & Excel (7 Jenis) | Semua Acara | Acara Miliknya | Tidak | Riwayat Sendiri |
| Pengaturan Sistem & Audit Log | Ya | Tidak | Tidak | Aktivitas Sendiri |

---

## 6. Fitur & Modul yang Diimplementasikan

### A. Landing Page & Customer Portal
![](https://github.com/notdoppi/PBKK-C/blob/68a8e98f3e404feea6244429b0e909cfbf021968/quis/gambar/Screenshot%202026-12-09%20171544.png)
![](https://github.com/notdoppi/PBKK-C/blob/68a8e98f3e404feea6244429b0e909cfbf021968/quis/gambar/Screenshot%202026-12-09%20171608.png)
- **Landing Page (`/`):** Hero section modern dengan preview kartu E-Ticket, *floating search bar* pencarian acara & kategori, pil kategori cepat, bagian **Event Populer**, **Event Terbaru**, dan panduan **3 Langkah Cara Kerja TIKETIN**.
- **Katalog & Detail Acara (`/events`, `/events/{slug}`):** Pencarian, filter kategori, pengurutan (terdekat, populer, terbaru, termurah), tampilan sisa kuota live, serta kalkulator total biaya otomatis (`Subtotal + Biaya Admin − Diskon`).
- **Booking & Payment Checkout (`/customer/bookings/{code}`):** Timer hitung mundur pembayaran, pilihan metode (QRIS, Virtual Account, E-Wallet, Transfer Bank, Konfirmasi Manual + upload bukti), serta **Payment Gateway Sandbox Simulator** yang memicu validasi webhook HMAC-SHA256 secara nyata.
- **My Tickets & PDF Download (`/customer/tickets`):** Kartu E-Ticket bergaya boarding pass lengkap dengan QR Code PNG dan tombol unduh **E-Ticket PDF**.
- **Profil & Keamanan (`/customer/profile`):** Update profil, ubah password, fitur lupa & reset password, serta riwayat aktivitas akun.

### B. Management Portal (`/admin/*`)
- **Dashboard Analitik (`/admin/dashboard`):** 4 kartu KPI, grafik penjualan & pendapatan 7 hari terakhir (Chart.js), grafik omzet per kategori, daftar transaksi terbaru, dan progress acara populer.
- **Kelola Acara & Poster (`/admin/events`):** CRUD acara lengkap dengan unggah poster tervalidasi MIME + nama acak, soft delete, dan penugasan Ticket Officer.
- **Kelola Kategori Tiket (`/admin/tickets`):** CRUD harga, kuota, batas beli/order, periode penjualan, dan pemantauan stok (`Quota / Reserved / Sold / Available`).
- **Kelola Transaksi & Pembayaran (`/admin/bookings`, `/admin/payments`):** Filter status, tombol lepas booking kedaluwarsa, verifikasi manual, proses refund otomatis, serta log callback webhook (`payment_logs`).
- **Peserta & E-Ticket (`/admin/etickets`):** Daftar peserta per acara, status tiket (`Valid`/`Used`/`Cancelled`), dan waktu check-in.
- **Validasi QR Check-in (`/admin/checkin`):** Pemindai kamera QR (`html5-qrcode`) + input manual kode tiket/token, validasi atomik anti-scan ganda, rekap kehadiran live, dan riwayat check-in.
- **Laporan Terintegrasi (`/admin/reports`):** Filter jenis laporan, acara, dan rentang tanggal untuk seluruh 7 laporan PRD (`FR-061` Daftar Acara, `FR-062` Penjualan Tiket, `FR-063` Transaksi Pembayaran, `FR-064` Pendapatan per Acara, `FR-065` Penjualan per Kategori Tiket, `FR-066` Daftar Peserta, `FR-067` Kehadiran Peserta) dengan ekspor **PDF** dan **Excel `.xlsx`**.
- **Pengguna & Pengaturan (`/admin/users`, `/admin/categories`, `/admin/settings`):** CRUD akun, toggle aktif/nonaktif, CRUD kategori acara, konfigurasi biaya admin & durasi booking, serta audit log sistem.

---

## 7. Panduan Instalasi & Menjalankan Aplikasi (Menggunakan Laragon)

### Prasyarat
- **Laragon** ([laragon.org](https://laragon.org/)) — sudah mencakup **PHP 8.2+**, **MySQL 8 / MariaDB**, **Composer**, dan **HeidiSQL**.
- **Git** & **VS Code** (opsional untuk editor/terminal).

> Pastikan ekstensi PHP berikut aktif di Laragon (*Menu → PHP → Extensions*): `intl`, `mbstring`, `mysqli`, `pdo_mysql`, `gd`, `curl`, `openssl`, `zip`, `fileinfo`.

### Langkah-Langkah Menjalankan

#### 1. Clone Repository & Install Dependensi
Buka **Terminal Laragon** atau terminal **VS Code**, lalu jalankan:
```bash
git clone <URL_REPOSITORY_GITHUB_ANDA>
cd <nama-folder-repo>
composer install
```

#### 2. Salin Template Environment (`.env`)
Salin file `env` menjadi `.env`:
- **Windows (PowerShell):**
  ```powershell
  Copy-Item env .env
  ```
- **Git Bash / Terminal Laragon:**
  ```bash
  cp env .env
  ```
Default konfigurasi di file `.env` sudah langsung cocok dengan **Laragon** (`hostname = 127.0.0.1`, `database = tiketin`, `username = root`, `password =` kosong, `port = 3306`).

#### 3. Nyalakan MySQL di Laragon
1. Buka aplikasi **Laragon**.
2. Klik tombol **Start All** (di kiri bawah) dan tunggu hingga service **MySQL (port 3306)** menyala.

#### 4. Buat Database `tiketin`
Pilih salah satu cara berikut:
- **Via HeidiSQL (GUI bawaan Laragon):**
  1. Klik tombol **Database** di Laragon → pilih sesi `Laragon.MySQL` → klik **Open**.
  2. Klik kanan pada `Laragon.MySQL` di panel kiri → **Create new** → **Database**.
  3. Isi nama database **`tiketin`** → klik **OK**.
- **Via Terminal Laragon (CLI):**
  ```bash
  mysql -u root -e "CREATE DATABASE IF NOT EXISTS tiketin CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
  ```

#### 5. Jalankan Migrasi & Seeder (atau Impor SQL)
Di terminal folder project, pilih salah satu cara:

- **Cara 1 — Migration & Seeder CodeIgniter 4 (Direkomendasikan):**
  ```bash
  php spark migrate --all
  php spark db:seed TiketinSeeder
  ```
- **Cara 2 — Impor File SQL Dump:**
  Impor file [`database/tiketin.sql`](database/tiketin.sql) ke database `tiketin` melalui HeidiSQL (*File → Run SQL file...*) atau CLI:
  ```bash
  mysql -u root tiketin < database/tiketin.sql
  ```

#### 6. Jalankan Server Pengembangan CodeIgniter 4
```bash
php spark serve --port=8080
```
Buka browser dan akses **`http://localhost:8080`**.

> **Catatan untuk Pengguna XAMPP / MySQL Service Lainnya:**  
> Langkahnya sama persis — cukup nyalakan **MySQL** di XAMPP Control Panel (atau service MySQL/MariaDB di macOS/Linux), buat database `tiketin`, sesuaikan `database.default.username` & `password` di `.env` jika berbeda, lalu jalankan langkah 5 dan 6.

---

## 8. Akun Demo Pengujian (Password: `password123`)

| Role | Email | Halaman Utama |
|------|-------|---------------|
| **Super Admin** | `admin@tiketin.id` | `http://localhost:8080/admin/dashboard` |
| **Event Organizer** | `organizer@tiketin.id` | `http://localhost:8080/admin/dashboard` |
| **Ticket Officer** | `officer@tiketin.id` | `http://localhost:8080/admin/checkin` |
| **Customer** | `customer@tiketin.id` | `http://localhost:8080/customer/dashboard` |

*(Halaman `/login` menyediakan tombol quick-fill 4 role untuk memudahkan demonstrasi.)*

---

## 9. Hasil Pengujian

### A. Pengujian Otomatis (PHPUnit Feature Test)
Untuk menjalankan pengujian otomatis, buat database uji `tiketin_test` terlebih dahulu:
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS tiketin_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php vendor/bin/phpunit --no-coverage tests/feature/TiketinCoreTest.php
```

**Hasil Eksekusi:** `OK (4 tests, 30 assertions)`
- `testEndToEndBookingPaymentWebhookEticketAndCheckIn` — Memverifikasi reservasi stok atomik, penolakan webhook signature palsu (HTTP 401), penerimaan webhook HMAC-SHA256 valid (HTTP 200), idempotency saat callback diulang, perpindahan stok `reserved → sold`, penerbitan E-Ticket & QR PNG unik, check-in berhasil, serta penolakan scan ganda.
- `testExpiredBookingReleasesReservedStock` — Memverifikasi booking kedaluwarsa otomatis berubah ke `Expired` dan mengembalikan stok reservasi.
- `testOversellingIsPrevented` — Memverifikasi sistem menolak pemesanan melebihi kuota/batas maksimum per transaksi.
- `testReportingPdfAndExcelGeneration` — Memverifikasi pembuatan file biner PDF (`%PDF-`) dan Excel `.xlsx` (`PK`).

### B. Pengujian End-to-End (Browser UAT)
Seluruh alur telah diverifikasi langsung melalui browser pada `http://localhost:8080`:
1. **Landing Page (`/`):** Seluruh elemen hero, pencarian, kategori, dan 6 poster acara termuat sempurna tanpa error console.
2. **Alur Customer:** Login → pilih tiket dengan kalkulasi live → buat booking → buat pembayaran QRIS → simulasi callback webhook `Paid` → E-Ticket & QR Code tampil dan PDF dapat diunduh.
3. **Alur Admin & Organizer:** Dashboard KPI + grafik Chart.js serta seluruh modul CRUD (Acara, Kategori Tiket, Booking, Pembayaran, Peserta, Pengguna, Pengaturan) berjalan normal.
4. **Validasi QR Check-in (`/admin/checkin`):** Scan pertama kode tiket valid menghasilkan status hijau **CHECK-IN BERHASIL**; scan ulang kode yang sama langsung ditolak dengan pesan merah **DITOLAK (sudah pernah digunakan)**.
5. **Ekspor Laporan (`/admin/reports`):** Unduh laporan **PDF** (`application/pdf`) dan **Excel** (`.xlsx`) berhasil dengan HTTP 200.
=======
# QUIS-PBKK-C
>>>>>>> f1396134b5c3bd570867c1dc9f197306583ea08a
