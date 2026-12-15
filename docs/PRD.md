# PRD Aplikasi Pengelolaan Laundry (v1.1)

## Ringkasan

Aplikasi web untuk mengelola operasional laundry dengan beberapa outlet: pelanggan, transaksi, pembayaran, status cucian, cetak struk, dan laporan. Dokumen ini menyelaraskan PRD awal dengan implementasi v1.1 di repositori [laundry-app](https://github.com/fathur8790-thur/laundry-app).

**Masalah yang diselesaikan**: pencatatan transaksi dan pendapatan beberapa outlet perlu berada di satu aplikasi, dengan hak akses yang dibatasi sesuai tugas masing-masing peran.

**Tujuan**:
1. Admin dan kasir mencatat transaksi, mencetak struk, dan menerima pembayaran dengan total yang dihitung otomatis.
2. Owner memantau pendapatan dan mencetak laporan khusus outletnya sendiri.
3. Admin mengatur semua outlet, paket cuci, pengguna, dan data pelanggan dari satu aplikasi.

## Pengguna dan Hak Akses

| Fitur | Admin | Kasir | Owner |
|---|---|---|---|
| Dashboard | Semua outlet | Outlet sendiri | Outlet sendiri |
| Kelola outlet, paket cuci, dan pengguna | Ya | Tidak | Tidak |
| Tambah dan edit pelanggan | Ya | Ya | Tidak |
| Hapus pelanggan | Ya | Tidak | Tidak |
| Transaksi, pembayaran, status cucian, cetak struk | Semua outlet | Outlet sendiri | Tidak |
| Laporan (filter tanggal/status) dan cetak | Semua outlet | Outlet sendiri | Outlet sendiri |

Data pelanggan dipakai bersama oleh semua outlet, termasuk angka jumlah pelanggan di dashboard. Karena dipakai bersama lintas outlet, hanya Admin yang dapat menghapus data pelanggan.

## Fitur

- **Login**: autentikasi dengan username dan password, diarahkan ke halaman sesuai peran, dilindungi pembatasan percobaan gagal (maksimal 5 gagal per pasangan username+IP dan 20 gagal per IP dalam 15 menit).
- **Outlet**: nama, alamat, telepon, dan owner (relasi 1 outlet maksimal 1 owner).
- **Paket cuci**: nama, jenis (`kiloan`, `selimut`, `bedcover`, `kaos`, `lain`), harga, dan outlet.
- **Pengguna**: nama, username unik, password, peran (`admin`, `kasir`, `owner`), dan outlet.
- **Pelanggan**: nama, nomor telepon, alamat, jenis kelamin, dan nomor KTP (opsional).
- **Dashboard**: jumlah outlet (atau jumlah paket outlet untuk kasir/owner), jumlah pelanggan, jumlah transaksi, serta penghasilan total, tahun ini, bulan ini, dan minggu ini.
- **Struk transaksi**: nota cetak per transaksi berisi identitas outlet, invoice, pelanggan, rincian harga, status pembayaran, uang bayar, dan kembalian.
- **Laporan**: daftar transaksi dengan filter rentang tanggal (`date_from`, `date_to`) dan status pembayaran (`semua`, `dibayar`, `belum`), lengkap dengan ringkasan total pendapatan dibayar dan mode cetak yang membawa filter aktif.

## Alur Transaksi

1. Admin atau kasir memilih pelanggan, atau mendaftarkan pelanggan baru.
2. Pilih satu paket, isi jumlah (`kg` atau `pcs`), biaya tambahan, diskon, pajak, dan keterangan opsional.
3. Sistem menyimpan transaksi secara atomik dengan kode invoice, status `baru`, dan `belum` dibayar. Struk sementara dapat langsung dicetak.
4. Admin atau kasir menerima pembayaran lunas, lalu aplikasi menampilkan kembalian dan tombol cetak struk lunas.
5. Admin atau kasir memperbarui status cucian (`baru`, `proses`, `selesai`, `diambil`).

## Aturan Bisnis

- **Total tagihan**: `round((harga * jumlah) - diskon + biaya_tambahan + pajak)` dibulatkan ke rupiah bulat (tanpa pecahan sen), minimal `0`.
- Diskon berupa persen (`0` sampai `100`) dari `harga * jumlah`. Biaya tambahan dan pajak berupa rupiah (`>= 0`).
- Total disimpan pada `detail_transaksi` saat transaksi dibuat, sehingga perubahan harga paket di masa depan tidak mengubah transaksi lama.
- Pembayaran harus lunas sekaligus, tidak boleh kurang dari total, dan tidak bisa dibayar dua kali.
- Batas waktu pembayaran otomatis 7 hari setelah transaksi dibuat.
- Status cucian dapat diubah antar `baru`, `proses`, dan `selesai` untuk koreksi input, tetapi status **`diambil` hanya diperbolehkan jika status pembayaran sudah `dibayar`**.
- Penghasilan di dashboard dan laporan hanya menghitung transaksi yang berstatus `dibayar`.
- Password pengguna baru atau perubahan password minimal 6 karakter. Jika kolom password dikosongkan saat edit, password lama tetap dipakai. *(Pengecualian data seed demo awal di `db_laundry.sql`: akun `admin` dan `owner` tetap menggunakan password demo 5 karakter.)*
- Pengguna tidak bisa menghapus akunnya sendiri.
- Satu outlet maksimal terhubung ke satu akun ber-role `owner`.

## Keamanan dan Teknis

- Setiap halaman terproteksi wajib login dan sesuai peran (redirect langsung berhenti dengan `exit`).
- Password disimpan sebagai hash bcrypt (`password_hash`), bukan teks asli atau MD5.
- Seluruh query SQL menggunakan prepared statements dan seluruh output HTML di-escape (`htmlspecialchars`).
- Seluruh form ubah dan aksi hapus dilindungi metode `POST` dan token CSRF.
- Login dibatasi untuk menahan brute-force dan password spraying.
- Stack: PHP 8.1+ (diuji pada PHP 8.2) dan MySQL 5.7+ / MariaDB 10.4+ (mendukung koneksi lokal maupun MySQL Cloud ber-TLS melalui `DB_SSL` dan `DB_SSL_CA` di `.env`).

## Di Luar Cakupan Versi Ini

- Edit atau batalkan transaksi yang sudah tersimpan
- Lebih dari satu paket dalam satu transaksi
- Cicilan atau integrasi pembayaran online
- Halaman publik untuk pelanggan mengecek status cucian mandiri

## Kriteria Selesai (Verifikasi Manual di XAMPP / MySQL)

Tes otomatis di repo (`php tests/run_tests.php`) menguji logika bisnis, rate limiter, parser filter, dan regresi keamanan tanpa koneksi database. Cek berikut perlu dilakukan manual setelah import database:

- [ ] `database/db_laundry.sql` dapat di-import tanpa error pada MySQL strict mode.
- [ ] Keempat akun demo (`admin`, `kasirmerah`, `kasirputih`, `owner`) bisa login, dan 5 kali gagal login berturut-turut memicu pesan batas percobaan.
- [ ] Kasir dan owner hanya melihat transaksi outletnya, walau parameter `?id=` di URL diganti.
- [ ] Kasir dapat menambah pelanggan tanpa mengisi No KTP, dan tidak melihat/mengakses aksi hapus pelanggan.
- [ ] Total transaksi dengan diskon, biaya tambahan, dan pajak cocok dengan hitungan manual (rupiah bulat).
- [ ] Status `diambil` ditolak sebelum transaksi dibayar, dan bisa disimpan setelah transaksi dilunasi.
- [ ] Pembayaran menampilkan kembalian yang benar dan tombol Cetak Struk menampilkan rincian lengkap.
- [ ] Filter tanggal dan status di Laporan berfungsi serta terbawa saat Cetak Laporan.
- [ ] Edit pengguna dengan kolom password kosong mempertahankan password lama, dan hapus outlet/paket yang masih dipakai menampilkan pesan ramah tanpa error fatal.
