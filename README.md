# Aplikasi Pengelolaan Laundry

Aplikasi web pengelolaan operasional laundry berbasis PHP native dan MySQL dengan tiga peran pengguna: **Admin**, **Kasir**, dan **Owner**. Spesifikasi produk lengkap tersedia di [docs/PRD.md](docs/PRD.md).

## Fitur Utama (v1.1)

- **Admin**: manajemen outlet (1 outlet = maksimal 1 owner), paket cuci, pengguna, pelanggan (termasuk hapus pelanggan), transaksi, cetak struk, konfirmasi pembayaran, status cucian, serta laporan terfilter lintas semua outlet.
- **Kasir**: tambah dan edit pelanggan (No KTP opsional, No Telepon wajib), pencatatan transaksi (biaya tambahan, diskon persen, pajak, pembulatan rupiah, catatan), cetak struk, konfirmasi pembayaran, pembaruan status cucian (`diambil` wajib lunas), serta laporan terfilter khusus outlet sendiri.
- **Owner**: dashboard statistik pendapatan, filter laporan berdasarkan tanggal dan status pembayaran, serta cetak laporan khusus outlet miliknya.
- **Keamanan**: guard autentikasi/peran, prepared statements, escaping XSS, proteksi CSRF + `POST` untuk semua aksi hapus, hashing bcrypt, serta pembatasan percobaan login gagal (rate limiting).

## Struktur Proyek

```text
.
├── index.php                # Halaman login
├── cek_login.php            # Autentikasi pengguna, sesi, dan login rate limiter
├── config/
│   └── app.php              # Koneksi DB (+ opsi SSL), guard role, CSRF, bcrypt, pricing, rate limiter, filter laporan
├── docs/
│   └── PRD.md               # Product Requirements Document (v1.1)
├── includes/
│   ├── layout/              # Header, footer, dan flash alert bersama
│   └── pages/               # Modul halaman bersama (dashboard, pelanggan, transaksi, struk, laporan, cetak, logout)
├── admin/                   # Entry point role admin & CRUD khusus admin (outlet, paket, pengguna)
├── kasir/                   # Entry point role kasir (terisolasi per outlet)
├── owner/                   # Entry point role owner (terisolasi per outlet)
├── database/
│   └── db_laundry.sql       # Skema database dan data awal
├── assets/                  # CSS, JS, font, gambar template Atlantis Lite & Colorlib Login
├── tests/
│   └── run_tests.php        # Suite pengujian unit dan regresi statis via CLI PHP
└── .github/workflows/ci.yml # CI lint PHP 8.2 dan pengujian otomatis
```

## Prasyarat

- PHP 8.1 atau 8.2+ dengan ekstensi `mysqli`
- MySQL 5.7+ / 8.0+ atau MariaDB 10.4+ (lokal seperti XAMPP/Laragon atau Managed MySQL Cloud seperti TiDB Cloud / Aiven)
- Web server Apache/Nginx atau PHP built-in server untuk pengembangan lokal

## Cara Instalasi Lokal

1. Clone repositori ke direktori web server Anda (misalnya `C:\xampp\htdocs\laundry-app`):
   ```bash
   git clone https://github.com/fathur8790-thur/laundry-app.git
   cd laundry-app
   ```
2. Buat database bernama `db_laundry` di MySQL/phpMyAdmin, lalu import file [database/db_laundry.sql](database/db_laundry.sql).
3. Salin `.env.example` menjadi `.env` dan sesuaikan kredensial database bila berbeda dari default XAMPP (aktifkan `DB_SSL=true` dan isi `DB_SSL_CA` bila memakai MySQL Cloud):
   ```bash
   cp .env.example .env
   ```
4. Buka aplikasi melalui browser (misalnya `http://localhost/laundry-app/`).

## Akun Demo (Data Awal SQL)

Data awal di `database/db_laundry.sql` menyertakan akun uji berikut (password tersimpan dengan hash bcrypt):

| Role | Username | Password | Outlet |
|---|---|---|---|
| Admin | `admin` | `admin` | Outlet Merah (akses semua outlet) |
| Kasir | `kasirmerah` | `kasirmerah` | Outlet Merah |
| Kasir | `kasirputih` | `kasirputih` | Outlet Putih |
| Owner | `owner` | `owner` | Outlet Putih |

> Ganti atau hapus akun demo di atas serta gunakan user database non-root sebelum menjalankan aplikasi di server produksi. Pastikan juga koneksi HTTPS aktif agar flag `Secure` pada cookie sesi ikut aktif.

## Pengujian Lokal

Jalankan pemeriksaan sintaks PHP dan pengujian otomatis tanpa dependensi tambahan:

```bash
php tests/run_tests.php
```

## Lisensi

Proyek ini menggunakan lisensi [MIT](LICENSE) (berbasis karya awal Apip-Luki, 2020) dengan template UI Atlantis Lite.
