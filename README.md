# PetCare POS & Hotel Management

Aplikasi web terpadu **PHP 8.2 + MySQL** untuk operasional **Pet Shop (POS Ritel & Repack Pakan)**, **Pet Hotel**, **Live Tracking Penitipan**, **Pembayaran Online**, dan **Portal Mandiri Pelanggan**.

## Fitur Utama
- **Kasir POS Hibrida (`penjualan.php`)**: Transaksi ritel, produk repack eceran, pelunasan Pet Hotel, dan cetak struk (`struk.php`).
- **Pet Hotel & Check-Out Hibrida (`booking_inap.php`)**: Check-in/out kamar, perhitungan denda overstay otomatis, update kondisi harian anabul, verifikasi pembayaran online, serta penerbitan struk otomatis saat lunas tanpa denda.
- **Konversi Repack & Inventaris (`repack.php`, `stok.php`, `barang.php`, `pembelian.php`)**: Pemecahan karung pakan ke eceran, monitoring stok kritis, dan pengadaan vendor.
- **Laporan Rekap Eksekutif (`cetak_rekap.php`)**: Export Laporan Penjualan & Pengadaan ke **PDF (A4 Landscape)** dan **Excel (`.xls`)**.
- **Portal Mandiri Pelanggan (`portal/`)**: Registrasi/login/reset password, kelola anabul (upload foto asli + spesies fleksibel), Live Tracking, Booking Online, Pembayaran Online (QRIS / Transfer Bank / E-Wallet), Riwayat Struk, dan Profil Pemilik Akun.
- **Tema Dinamis (`pengaturan.php`)**: Pengaturan nama toko, tarif denda overstay per jam, dan warna tema global.

## Persyaratan & Deploy

### 1. Variabel Environment (Production / Railway / Docker)
Aplikasi otomatis membaca variabel MySQL Railway maupun standar `DB_*`:
- `MYSQLHOST` / `DB_HOST` (default: `localhost`)
- `MYSQLPORT` / `DB_PORT` (default: `3306`)
- `MYSQLDATABASE` / `DB_DATABASE` (default: `petcare_db`)
- `MYSQLUSER` / `DB_USERNAME` (default: `root`)
- `MYSQLPASSWORD` / `DB_PASSWORD` (default: kosong)
- `APP_URL` *(opsional)* — jika tidak diisi, `BASE_URL` otomatis terdeteksi dari domain & HTTPS proxy.

### 2. Inisialisasi Database (Fresh Launch)
1. Set environment `ALLOW_INSTALL=true` sementara pada server produksi (atau impor langsung `database/petcare_schema.sql` lewat phpMyAdmin / MySQL client).
2. Buka `/install.php` sekali untuk membuat seluruh tabel bersih tanpa data dummy.
3. Setelah selesai, **hapus atau set `ALLOW_INSTALL=false`** (atau hapus file `install.php`).
4. Login pertama ke `/login.php` dengan akun administrator awal (`admin` / `password`), lalu **segera ubah password** di menu **Staf & Pengguna** dan tambahkan data kamar, produk, serta akun kasir Anda.
