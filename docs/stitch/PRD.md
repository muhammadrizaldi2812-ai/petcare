# PRD: PetCare POS & Hotel Management (Web App, Portal & Reporting)

**Dokumen:** Product Requirements Document (PRD)  
**Cakupan:** Landing Page (`index.php`), Admin & Kasir POS Suite, Portal Mandiri Pelanggan (`portal/`), Live Tracking & Pembayaran Online, dan Export Laporan PDF/Excel (`cetak_rekap.php`)  
**Target Tool Desain:** Google Stitch & Implementasi PHP 8.2 Native + MySQL  
**Bahasa Antarmuka:** Bahasa Indonesia (`id`)  
**Status:** Implemented, Verified & Screenshot-Documented (`screenshots/frontend/index.html`)

---

## 1. Ringkasan Produk (Product Overview)

**PetCare POS & Hotel Management** adalah platform web terpadu untuk operasional **Pet Shop (kasir ritel & pemecahan karung/repack pakan)**, **Salon**, dan **Pet Hotel**. Aplikasi terdiri dari 4 pilar utama:

1. **Public Landing Page (`index.php`):** Gerbang dua arah untuk pemilik anabul (melihat paket kamar Pet Hotel bergambar anabul & masuk ke Portal Pelanggan) dan staf/admin (masuk ke Sistem POS).
2. **Admin & Kasir POS Suite (`dashboard.php`, `penjualan.php`, `booking_inap.php`, `repack.php`, `stok.php`, `barang.php`, `kandang.php`, `customer.php`, `pembelian.php`, `vendor.php`, `kategori.php`, `users.php`, `pengaturan.php`):** Operasional harian kasir & admin berbasis *role-based access control* (`admin` dan `kasir`), termasuk verifikasi pembayaran online, log perawatan harian anabul, dan check-out hibrida (struk otomatis saat lunas tanpa denda vs POS saat ada denda/sisa).
3. **Portal Mandiri Pelanggan (`portal/`):** Layanan mandiri lengkap bagi pemilik anabul mencakup **Beranda**, **Anabul Saya** (upload foto asli + spesies kustom), **Live Tracking** (progres 4 tahap + countdown + log perawatan harian), **Booking Online**, **Pembayaran Online** (QRIS / Transfer Bank / E-Wallet), **Riwayat Struk** (dengan fitur sembunyikan/pulihkan), dan **Profil Pemilik Akun**.
4. **Laporan Rekapitulasi Eksekutif (`cetak_rekap.php`):** Generator output **PDF (siap cetak A4 Landscape)** dan **Excel (`.xls`)** untuk Laporan Penjualan maupun Laporan Pengadaan Pasokan.

---

## 2. Tujuan & Sasaran (Goals & Objectives)

- **Identitas Visual Seragam & Bebas Emoji:** Seluruh antarmuka memakai warna tema dinamis (`assets/css/dynamic.php`), **nol emoji**, **100% ikon outline (line)** di seluruh halaman termasuk sidebar, serta foto anabul asli/studio.
- **Pengelolaan Profil Anabul Fleksibel:** Pelanggan maupun staf dapat mengunggah foto asli anabul (`JPG`/`PNG`/`WEBP` ≤ 3 MB) dan menuliskan jenis spesies kustom saat memilih `"Lainnya"`.
- **Transparansi Penitipan & Pembayaran Online Tanpa Risiko Dobel Transaksi:**
  - Pelanggan bisa memantau kondisi harian anabul secara real-time di **Live Tracking** dan membayar DP / pelunasan secara online.
  - Selama anabul masih `Booking` atau `Check-In`, pembayaran online terverifikasi dicatat sebagai deposit (`uang_muka_dp`), sehingga saat waktu jemput tiba denda overstay tetap terhitung akurat dalam **1 struk final**.
  - Saat check-out: jika **lunas (`Rp 0`) & tanpa denda**, kasir bisa 1-klik **Selesaikan & Terbitkan Struk** otomatis; jika **ada denda atau sisa**, sistem otomatis meneruskan tagihan ke **POS Minimart**.
- **Anti-Duplikat & Anti-Resubmit (PRG):** Seluruh alur pengiriman pembayaran online (`portal/pembayaran.php`) dan verifikasi/aksi booking (`booking_inap.php`) menerapkan pola **Post-Redirect-Get (PRG)**, penguncian status atomik, serta pencegahan duplikat pending.
- **Pelaporan Siap Cetak & Responsif Penuh:** Output PDF/Excel eksekutif langsung dari filter periode, serta tampilan responsif penuh dari desktop lebar hingga ponsel `≤ 420px`.

---

## 3. Target Pengguna & Hak Akses (Personas & RBAC)

| Persona | Halaman yang Diakses | Kebutuhan & Aksi Utama |
| :--- | :--- | :--- |
| **Pemilik Anabul (Customer)** | `index.php`, `portal/index.php`, `portal/my_pets.php`, `portal/track.php`, `portal/booking.php`, `portal/pembayaran.php`, `portal/riwayat.php`, `portal/profil.php`, `struk.php` | Melihat harga kamar Pet Hotel, daftar/login/reset password portal, kelola profil anabul (foto kustom, spesies kustom, berat, alergi, karakter), booking kamar, pantau Live Tracking & log perawatan harian, bayar DP/pelunasan online, cek/sembunyikan riwayat struk, dan ubah profil/password akun. |
| **Kasir (`kasir`)** | `dashboard.php`, `penjualan.php`, `booking_inap.php`, `customer.php`, `barang.php`, `laporan_penjualan.php`, `cetak_rekap.php`, `struk.php` | Transaksi POS ritel/repack, check-in/out Pet Hotel, verifikasi pembayaran online (`Terima`/`Tolak`), input log kondisi harian anabul, terbitkan struk otomatis (lunas tanpa denda) atau bawa tagihan denda ke POS, tambah pelanggan/anabul (beserta foto & spesies kustom), dan cetak/ekspor rekap penjualan. |
| **Admin (`admin`)** | Seluruh modul Kasir (mode monitoring pada booking + akses penuh log perawatan harian & verifikasi pembayaran online) + `repack.php`, `stok.php`, `kandang.php`, `kategori.php`, `pembelian.php`, `vendor.php`, `laporan_pembelian.php`, `users.php`, `pengaturan.php` | Memantau analitik omzet & stok kritis, konversi repack pakan (dengan susut gram), pengadaan pasokan vendor, manajemen kamar/user/tema warna dinamis, tarif denda overstay, dan ekspor laporan periode. |

---

## 4. Alur Pengguna Utama (User Flows)

1. **Akses Awal (`GET /index.php`):**
   - Jika session staf aktif (`isLoggedIn()`) → Redirect otomatis ke `dashboard.php`.
   - Jika belum login → Tampilkan Landing Page (`index.php`) dengan navigasi *smooth scroll* (`#kamar-hotel`, `#fitur-utama`) serta CTA ke `login.php`, `portal/index.php`, dan `install.php`.
2. **Alur Profil Anabul (Foto Kustom & Spesies Fleksibel — `portal/my_pets.php` & `customer.php`):**
   - Tambah/Edit anabul → Unggah foto asli (`JPG`/`PNG`/`WEBP` maks. 3 MB) dengan *live thumbnail preview* (dan opsi hapus foto kustom saat edit) → Jika memilih spesies `Lainnya`, kolom teks **"Sebutkan Spesies Hewan"** otomatis muncul dan wajib diisi → Tersimpan ke `hewan_peliharaan.spesies` (`VARCHAR(60)`) & `hewan_peliharaan.foto_hewan` (`uploads/hewan/`) → Foto langsung tampil di seluruh portal & halaman staf, serta bisa diperbesar lewat lightbox di `my_pets.php`.
3. **Alur Booking, Live Tracking & Perawatan Harian (`portal/booking.php` → `booking_inap.php` → `portal/track.php`):**
   - Pelanggan booking kamar → Staf klik `Check-In Sekarang` saat anabul tiba → Staf/Admin menambahkan update kondisi harian (`Makan`, `Aktivitas`, `Kesehatan`, `Kebersihan`, `Catatan`) via modal **Update Kondisi** → Pelanggan memantau progres 4 tahap, timer real-time, estimasi biaya, dan timeline perawatan harian di `portal/track.php`.
4. **Alur Pembayaran Online & Check-Out Hibrida (`portal/pembayaran.php` ↔ `booking_inap.php` ↔ `penjualan.php`):**
   - Hanya reservasi dengan `sisa tagihan > Rp 0` yang muncul di form pembayaran online (reservasi yang sudah `Rp 0` tidak lagi menawarkan input nominal).
   - Pelanggan memilih `Pelunasan Penuh` atau `DP (50%)`, memasukkan nominal tepat (kelipatan `Rp 1`, `min="1" step="1"`), memilih metode (`QRIS` / `Transfer Bank` / `E-Wallet`), opsional unggah bukti (`uploads/pembayaran/`), lalu submit → **PRG redirect** + guard anti-duplikat pending.
   - Kasir memverifikasi di panel **Konfirmasi Pembayaran Online** (`booking_inap.php`) → Verifikasi atomik (`WHERE status_bayar = 'Menunggu_Verifikasi'`) + **PRG redirect** agar refresh (F5) tidak mengirim ulang konfirmasi lama.
   - Selama status masih `Booking`/`Check-In`, nominal terverifikasi menambah saldo `uang_muka_dp`.
   - Saat penjemputan (Kasir klik **Proses Check-Out & Hitung Denda**):
     - **Tanpa denda (`Rp 0`) & sisa `Rp 0`:** Hanya muncul tombol **"Selesaikan & Terbitkan Struk"** → 1 klik langsung menutup inap (`Selesai`), mengosongkan kamar, menerbitkan struk `INV-...`, dan menampilkan tautan **Lihat / Cetak Struk**.
     - **Ada denda overstay (`> Rp 0`) atau masih ada sisa (`> Rp 0`):** Hanya muncul tombol **"Lanjutkan Bayar Denda ke POS"** / **"Lanjutkan ke Kasir POS"** → Mengunci tagihan (`Menunggu_Pembayaran`) dan mengarahkan ke `penjualan.php?stay_checkout=...` agar denda/sisa tercatat dalam **1 struk final** (atau dilunasi online saat `Menunggu_Pembayaran` yang otomatis settle ke POS saat diverifikasi).
5. **Alur Kasir POS (`penjualan.php`):**
   - Cari/filter produk (`Semua Produk`, `Pakan & Ritel`, `Repack Eceran`) → Klik kartu produk (`152px` fixed height) → Pilih pelanggan (atau Pelanggan Umum) → Input uang tunai / klik nominal cepat (`Uang Pas`, `50K`, `100K`, `200K`) → Klik `Bayar & Cetak Nota` (`btn-primary`) → Redirect ke `struk.php`.
6. **Alur Profil Pemilik & Privasi Riwayat (`portal/profil.php` & `portal/riwayat.php`):**
   - Pelanggan mengedit nama, telepon, email pemulihan, dan alamat; mengganti password; serta menyembunyikan (*soft-hide*) sebagian atau seluruh riwayat transaksi di portal tanpa menghapus catatan pembukuan toko, dengan tombol **Tampilkan Kembali** kapan saja.
7. **Alur Pelaporan PDF & Excel (`laporan_penjualan.php` / `laporan_pembelian.php` → `cetak_rekap.php`):**
   - Filter rentang tanggal → Klik `Cetak / PDF` (lembar A4 Landscape eksekutif) atau `Export Excel` (unduh `.xls` UTF-8 BOM).

---

## 5. Spesifikasi Modul & Skema Data Tambahan

### 5.1. Landing Page (`index.php`)
- **Sticky Glass Navbar:** Logo paw kotak `36×36px` (`aspect-ratio: 1/1`), menu tengah (`Pet Hotel`, `Fitur Utama`, `Portal Pelanggan`), tombol `Portal` dan `Masuk POS`.
- **Split 2-Column Hero & Stats Strip:** 4 chip kategori hewan bergambar asli, showcase `hero-pets.jpg` + 2 *floating glass cards*, dan 4 kartu statistik.
- **4 Kartu Pricing Pet Hotel (`#kamar-hotel`):** `Small` (`Rp50.000`), `Medium` (`Rp75.000`), `Large` (`Rp110.000`), dan kartu gelap featured `VIP AC` (`Rp175.000`).
- **Bento Grid Fitur (`#fitur-utama`)** & **Bottom CTA Banner** dengan 4 avatar foto anabul dan footer minimalis.

### 5.2. Admin & Kasir POS Suite
- **Sidebar (`sidebar.php` & `assets/js/adminator.js`):** 100% ikon Bootstrap Icons **outline**, collapsible desktop (`256px` ↔ `72px` via `localStorage`), dan *off-canvas drawer* mobile (`≤ 991px`).
- **Kasir POS (`penjualan.php` & `assets/js/kasir.js`):** Kartu produk fixed `152px`, klik kartu langsung tambah ke keranjang, tombol bayar seragam warna tema (`btn-primary`).
- **Pet Hotel Front-Desk (`booking_inap.php`):** Panel verifikasi pembayaran online, modal update kondisi harian, modal check-out adaptif (auto-settle vs POS), dan avatar foto anabul asli.
- **Master Pelanggan (`customer.php`):** Modal tambah pelanggan + anabul dan modal tambah anabul mendukung upload foto anabul serta input spesies kustom (`spesies_lainnya`).

### 5.3. Portal Mandiri Pelanggan (`portal/`)
- `portal/index.php`: Login / Registrasi / Lupa & Reset Password + Beranda ringkasan penitipan aktif & daftar anabul berfoto asli.
- `portal/my_pets.php`: CRUD anabul dengan upload foto + live preview + hapus foto kustom + photo lightbox + input spesies kustom dinamis.
- `portal/track.php`: Live Tracking penitipan aktif (4-step progress, live countdown, estimasi biaya, timeline log perawatan harian).
- `portal/booking.php`: Reservasi kamar Pet Hotel online.
- `portal/pembayaran.php`: Pembayaran DP/Pelunasan online (QRIS, Transfer Bank, E-Wallet, upload bukti, anti-duplikat, PRG).
- `portal/riwayat.php`: Daftar struk transaksi pelanggan dengan dukungan soft-hide per item.
- `portal/profil.php`: Edit profil pemilik, ganti password, serta bersihkan/pulihkan tampilan riwayat transaksi.

### 5.4. Ekstensi Skema Database (Auto-Migrated di Runtime & Sinkron di `database/petcare_schema.sql`)
- `hewan_peliharaan.spesies`: `VARCHAR(60) NOT NULL` (auto-migrated dari `ENUM` via `Hewan::ensureSchema()`).
- `hewan_peliharaan.foto_hewan`: `VARCHAR(255) NULL` (auto-migrated via `Hewan::ensureSchema()`, file disimpan di `uploads/hewan/`).
- `log_perawatan_inap`: Tabel log perawatan harian (`id_log`, `id_inap`, `id_user`, `kategori`, `kondisi`, `catatan`, `created_at`) auto-created via `Inap::ensureTrackingTable()`.
- `pembayaran_online`: Tabel transaksi pembayaran online (`id_pembayaran`, `kode_pembayaran`, `id_inap`, `id_customer`, `jenis_bayar`, `metode`, `channel`, `nominal`, `referensi`, `bukti_file`, `status_bayar`, `catatan_admin`, `verified_by`, `verified_at`, `created_at`) auto-created via `PembayaranOnline::ensureTable()`.
- `penjualan.hidden_by_customer`: `TINYINT(1) NOT NULL DEFAULT 0` (auto-migrated via `Customer::ensureHistoryVisibilityColumn()`).

---

## 6. Spesifikasi Responsivitas & Persyaratan Non-Fungsional

- **Responsivitas 4 Tier:** Desktop (`> 1024px`), Tablet (`721px – 1024px`), Mobile (`421px – 720px`), dan Small Mobile (`≤ 420px`) terverifikasi tanpa *horizontal overflow* di seluruh halaman publik, admin/kasir, dan portal pelanggan (terdokumentasi di `screenshots/frontend/index.html`).
- **Keamanan & Integritas Data:**
  - Transaksi POS memakai transaksi database ACID (`beginTransaction`/`commit`/`rollBack`) dengan `FOR UPDATE`.
  - Upload gambar (`uploads/hewan/`, `uploads/pembayaran/`) divalidasi ekstensi, ukuran maksimal `3 MB`, dan `getimagesize()` untuk foto anabul.
  - Verifikasi pembayaran online bersifat atomik (`rowCount() === 1`) dan seluruh form kritis memakai pola **Post-Redirect-Get (PRG)**.
  - Soft-hide riwayat di portal pelanggan tidak pernah menghapus data pembukuan toko.
- **Tema Dinamis & Aksesibilitas:** Perubahan warna tema di `pengaturan.php` langsung berlaku global melalui `assets/css/dynamic.php`; kontras minimal WCAG AA; `aria-hidden="true"` pada ikon dekoratif dan `alt` deskriptif pada foto.

---

## 7. Prompt Siap Pakai untuk Google Stitch

> Salin prompt di bawah ini ke **Google Stitch** bersamaan dengan file `DESIGN.md`:

```text
Design a responsive Indonesian SaaS & Pet Hotel web experience for "PetCare POS & Hotel Management" following the attached DESIGN.md (zero emojis, 100% outline icons everywhere including sidebar, uniform dynamic Ocean Sky Blue primary action buttons with no green primary buttons, and warm pet photography).

Include these key views (desktop 1440px and mobile 390px):
1. Landing Page (index.php): sticky frosted-glass navbar with locked 1:1 paw logo, split 2-column hero with 4 pet category photo chips and studio pet showcase + 2 floating glass cards, 4-column Pet Hotel pricing cards (Small, Medium, Large, dark featured VIP AC), asymmetric 12-column Bento feature grid, dark-slate CTA banner with 4 overlapping pet avatars, and clean footer.
2. Admin & Kasir POS Suite: collapsible sidebar with 100% outline icons, Hybrid POS (fixed 152px product cards + right cart panel with primary-blue "Bayar & Cetak Nota"), and Pet Hotel Front-Desk featuring Online Payment Verification panel (primary-blue "Terima" & red "Tolak"), daily care log modal, and adaptive Check-Out modal ("Selesaikan & Terbitkan Struk" when paid without overstay vs "Lanjutkan Bayar Denda ke POS" when overstay/balance exists).
3. Customer Self-Service Portal (portal/): 7-link glass navbar (Beranda, Anabul Saya, Live Tracking, Booking Online, Pembayaran, Riwayat Struk, Profil), Pet Profile cards with clickable uploaded pet photos + modal supporting live photo preview & dynamic custom species input ("Lainnya"), Live Tracking page with 4-step progress bar + countdown + daily care timeline, Online Payment page (QRIS/Bank Transfer/E-Wallet tabs, exact Rupiah input, proof upload, payment status history), and Account Profile page (edit profile, change password, soft-hide/restore transaction history).
```
