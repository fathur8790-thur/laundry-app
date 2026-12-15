# Aplikasi Pengelolaan Laundry

Aplikasi web pengelolaan operasional laundry berbasis PHP native dan MySQL dengan tiga peran pengguna: **Admin**, **Kasir**, dan **Owner**.

## Fitur Utama

- **Admin**: manajemen outlet, paket cuci, pengguna, pelanggan, transaksi, konfirmasi pembayaran, status cucian, serta laporan lintas semua outlet.
- **Kasir**: manajemen pelanggan, pencatatan transaksi (termasuk biaya tambahan, diskon persen, pajak, dan catatan), konfirmasi pembayaran, pembaruan status cucian, serta laporan khusus outlet tempat kasir bertugas.
- **Owner**: dashboard statistik pendapatan dan cetak laporan transaksi khusus outlet miliknya.

## Struktur Proyek

```text
.
├── index.php                # Halaman login
├── cek_login.php            # Autentikasi pengguna dan sesi
├── config/
│   └── app.php              # Koneksi DB, guard role, CSRF, hashing password, perhitungan harga, helper tanggal/rupiah
├── includes/
│   ├── layout/              # Header, footer, dan flash alert bersama
│   └── pages/               # Modul halaman bersama (dashboard, pelanggan, transaksi, laporan, cetak, logout)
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
- MySQL 5.7+ / 8.0+ atau MariaDB 10.4+ (misalnya melalui XAMPP atau Laragon)
- Web server Apache/Nginx atau PHP built-in server untuk pengembangan lokal

## Cara Instalasi Lokal

1. Clone repositori ke direktori web server Anda (misalnya `C:\xampp\htdocs\laundry-app`):
   ```bash
   git clone https://github.com/fathur8790-thur/laundry-app.git
   cd laundry-app
   ```
2. Buat database bernama `db_laundry` di MySQL/phpMyAdmin, lalu import file [database/db_laundry.sql](database/db_laundry.sql).
3. Salin `.env.example` menjadi `.env` dan sesuaikan kredensial database bila berbeda dari default XAMPP:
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
