# PRD: PetCare POS & Hotel Management (Web App, Portal & Reporting)

**Dokumen:** Product Requirements Document (PRD)  
**Cakupan:** Landing Page (`index.php`), Admin & Kasir POS Suite, Portal Pelanggan (`portal/`), dan Export Laporan PDF/Excel (`cetak_rekap.php`)  
**Target Tool Desain:** Google Stitch & Implementasi PHP Native  
**Bahasa Antarmuka:** Bahasa Indonesia (`id`)  
**Status:** Implemented & Responsive-Verified

---

## 1. Ringkasan Produk (Product Overview)

**PetCare POS & Hotel Management** adalah platform web terpadu untuk operasional **Pet Shop (kasir ritel & pemecahan karung/repack pakan)**, **Salon**, dan **Pet Hotel**. Aplikasi terdiri dari 4 area utama:

1. **Public Landing Page (`index.php`):** Gerbang dua arah untuk pemilik anabul (melihat paket kamar Pet Hotel bergambar anabul & masuk ke Portal Pelanggan) dan staf/admin (masuk ke Sistem POS).
2. **Sistem Kasir & Manajemen Operasional (`dashboard.php`, `penjualan.php`, `booking_inap.php`, `repack.php`, `stok.php`, `barang.php`, `kandang.php`, `customer.php`, dll.):** Operasional harian kasir dan admin berbasis *role-based access control* (`admin` dan `kasir`).
3. **Portal Mandiri Pelanggan (`portal/`):** Layanan mandiri bagi pemilik hewan untuk mendaftarkan/mengedit profil anabul, melakukan reservasi kamar Pet Hotel, dan melihat riwayat transaksi/struk.
4. **Laporan Rekapitulasi Eksekutif (`cetak_rekap.php`):** Generator output **PDF (siap cetak A4 Landscape)** dan **Excel (`.xls`)** untuk Laporan Penjualan maupun Laporan Pengadaan Pasokan.

---

## 2. Tujuan & Sasaran (Goals & Objectives)

- **Identitas Visual Pet-Friendly & Profesional:** Menghadirkan visual kucing, anjing, dan kelinci yang hangat dan estetis di halaman utama & profil anabul, tanpa mengorbankan presisi antarmuka bisnis POS.
- **Konsistensi Ikonografi Tanpa Emoji:** Menghilangkan seluruh emoji di seluruh sistem dan menggantinya dengan ikon vektor **outline (line)** serta foto anabul asli, ditambah umpan balik **outline → fill khusus pada menu sidebar** saat aktif/diklik.
- **Operasional POS Cepat & Stabil:** Katalog kasir menampilkan kartu produk berdimensi tetap (`152px`) agar tetap rapi meskipun hasil pencarian/filter hanya 1 baris, dengan alur klik-kartu langsung masuk keranjang.
- **Pelaporan Siap Cetak & Olah Data:** Menyediakan rekap penjualan dan pengadaan dalam format **PDF (A4 executive layout)** dan **Excel (`.xls`)** langsung dari filter periode aktif.
- **Responsif Penuh di Semua Perangkat:** Menjamin tampilan rapi tanpa *overflow*, logo tidak gepeng, dan tata letak kartu proporsional dari layar desktop lebar hingga ponsel `≤ 420px`.

---

## 3. Target Pengguna & Hak Akses (Personas & RBAC)

| Persona | Halaman yang Diakses | Kebutuhan & Aksi Utama |
| :--- | :--- | :--- |
| **Pemilik Anabul (Customer)** | `index.php`, `portal/index.php`, `portal/my_pets.php`, `portal/booking.php`, `portal/riwayat.php` | Melihat harga kamar Pet Hotel, mendaftar/login portal, mengelola profil anabul (berat, alergi, karakter), booking kamar inap, dan cek riwayat struk. |
| **Kasir (`kasir`)** | `dashboard.php`, `penjualan.php`, `booking_inap.php`, `customer.php`, `barang.php`, `laporan_penjualan.php`, `cetak_rekap.php`, `struk.php` | Memproses transaksi POS ritel/repack, pelunasan check-out Pet Hotel, check-in/out kamar, mencetak struk, dan mencetak/ekspor rekap harian. |
| **Admin (`admin`)** | Seluruh modul Kasir + `repack.php`, `stok.php`, `kandang.php`, `kategori.php`, `pembelian.php`, `vendor.php`, `laporan_pembelian.php`, `users.php`, `pengaturan.php` | Memantau analitik omzet & stok kritis, konversi repack pakan (dengan susut gram), pengadaan pasokan vendor, manajemen kamar/user/tema, dan ekspor laporan periode. |

---

## 4. Alur Pengguna Utama (User Flows)

1. **Akses Awal (`GET /index.php`):**
   - Jika session staf aktif (`isLoggedIn()`) → Redirect otomatis ke `dashboard.php`.
   - Jika belum login → Tampilkan Landing Page (`index.php`) dengan navigasi *smooth scroll* (`#kamar-hotel`, `#fitur-utama`) serta CTA ke `login.php`, `portal/index.php`, dan `install.php`.
2. **Alur Kasir POS (`penjualan.php`):**
   - Cari/filter produk (`Semua Produk`, `Pakan & Ritel`, `Repack Eceran`) → Klik kartu produk → Item masuk keranjang kanan → Pilih pelanggan (atau Pelanggan Umum) → Input uang tunai / klik tombol nominal cepat (`Uang Pas`, `50K`, `100K`, `200K`) → Klik `Bayar & Cetak Nota` → Redirect ke `struk.php`.
3. **Alur Pelaporan PDF & Excel (`laporan_penjualan.php` / `laporan_pembelian.php` → `cetak_rekap.php`):**
   - Pilih rentang tanggal → Klik `Filter Periode` → Klik `Cetak / PDF` (membuka lembar A4 eksekutif siap *Save as PDF*) atau `Export Excel` (langsung mengunduh file `.xls`).
4. **Alur Portal Pelanggan (`portal/`):**
   - Login/Registrasi akun pelanggan → Kelola profil anabul di `my_pets.php` → Pilih anabul & tanggal inap di `booking.php` → Pantau riwayat transaksi di `riwayat.php`.

---

## 5. Spesifikasi Fitur & Konten per Modul

### 5.1. Landing Page (`index.php`)
1. **Sticky Glass Navbar:**
   - Logo brand kotak (`36×36px` desktop, `34×34px` mobile, terkunci `aspect-ratio: 1/1`) berisi SVG outline paw + nama aplikasi (`APP_NAME`).
   - Menu tengah (desktop): `Pet Hotel`, `Fitur Utama`, `Portal Pelanggan`.
   - Aksi kanan: tombol ghost `Portal` (otomatis tersembunyi di `≤ 420px`) dan tombol primary `Masuk POS`.
2. **Split 2-Column Hero & Stats Strip (`#heroSpotlight`):**
   - **Kolom Kiri:** Status pill hijau (`Platform Terpadu Pet Shop, Repack & Pet Hotel`), Headline H1 dengan gradasi biru, subheadline, **4 Chip Kategori Hewan dengan avatar foto asli** (`Kucing`, `Anjing`, `Kelinci`, `Ras Besar`), 2 tombol CTA dengan ikon SVG outline (`Masuk ke Sistem Kasir & Staf (POS)` & `Buka Portal Mandiri Pelanggan`), dan link `Buka Setup Database`.
   - **Kolom Kanan:** Showcase foto `assets/img/hero-pets.jpg` (`4:3`) dengan 2 *floating glass cards* (`Mochi & Sahabat` berfoto avatar kucing di kiri atas; `Perawatan Penuh Kasih` berikon perisai SVG di kanan bawah).
   - **4-Column Stats Strip:** `4 Tipe Kamar`, `POS + Repack`, `Auto Overstay`, `Portal Mandiri`.
3. **Pilihan Kamar Pet Hotel (`#kamar-hotel` — 4 Kartu Pricing Bergambar):**
   - **Small — Cozy Stay (`Rp50.000/malam`):** Foto `pet-cat-cozy.jpg`, tag `Kucing & Kelinci`, CTA `Reservasi Kamar`.
   - **Medium — Comfort Stay (`Rp75.000/malam`):** Foto `pet-dog-comfort.jpg`, tag `Anjing Sedang / Kucing`, CTA `Reservasi Kamar`.
   - **Large — Spacious Stay (`Rp110.000/malam`):** Foto `pet-dog-large.jpg`, tag `Anjing Ras Besar`, CTA `Reservasi Kamar`.
   - **VIP AC — VIP Stay (`Rp175.000/malam`):** Kartu gelap *featured*, badge `PREMIUM AC`, foto `pet-vip-suite.jpg`, tag `Semua Anabul • VIP`, CTA `Reservasi VIP`.
   - Seluruh daftar fasilitas memakai ikon centang SVG outline.
4. **Fitur Unggulan — Asymmetric Bento Grid (`#fitur-utama`):**
   - 4 kartu (`7+5`, `6+6` kolom): *Kasir POS Hibrida & Repack Pakan*, *Pet Hotel & Denda Overstay*, *Portal Mandiri Pelanggan*, dan *Transaksi ACID & Kontrol Stok*. Seluruh ikon menggunakan SVG outline bertinta biru primer (tanpa emoji).
5. **Bottom CTA Banner & Footer:**
   - Banner gelap-biru menampilkan deretan 4 avatar foto anabul, watermark SVG paw outline di sudut, judul ajakan, dan 2 tombol CTA.
   - Footer minimalis dengan hak cipta dan link `Login Staf`, `Portal Pelanggan`, `Setup Database`.

### 5.2. Admin & Kasir POS Suite
- **Sidebar Navigasi (`sidebar.php` & `adminator.js`):**
  - Semua ikon default bertipe **outline (`bi-*`)**; menu aktif dan menu yang diklik otomatis beralih ke **fill (`bi-*-fill`)**.
  - Mendukung *collapse* desktop (`256px` ↔ `72px`) yang tersimpan di `localStorage`, serta *off-canvas drawer* di mobile (`≤ 991px`).
- **Kasir POS Hibrida (`penjualan.php` & `assets/js/kasir.js`):**
  - Katalog produk kiri + keranjang & pembayaran kanan.
  - Tinggi kartu produk dikunci `152px` (`grid-auto-rows: 152px; align-content: start;`) agar tidak memanjang ke bawah saat hasil filter/pencarian hanya sedikit.
  - Tidak menampilkan tombol "Tambah" terpisah pada kartu produk; klik kartu langsung menambah item ke keranjang.
- **Pelanggan, Kandang, Repack, Stok, Pengaturan, Struk:**
  - Bebas emoji; profil hewan di `booking_inap.php` dan `customer.php` menampilkan avatar foto anabul bulat `24×24px`, sedangkan label metadata memakai Bootstrap Icons outline.

### 5.3. Portal Mandiri Pelanggan (`portal/`)
- **Beranda (`portal/index.php`) & Anabul Saya (`portal/my_pets.php`):**
  - Kartu profil anabul menampilkan avatar foto kotak membulat (`48×48px` di Beranda, `52×52px` di Anabul Saya) sejajar rapi di kiri nama hewan, ras di bawah nama, serta tombol `Edit` / badge berat di kanan atas.
  - Grid memakai `minmax(min(100%, 300px), 1fr)` (`280px` di Beranda) agar aman di layar ponsel sempit.
  - Informasi berat, tanggal lahir, rekam alergi, dan karakter memakai ikon SVG outline.
- **Booking Online (`portal/booking.php`) & Riwayat Struk (`portal/riwayat.php`):**
  - Navbar konsisten dengan logo paw SVG outline terkunci kotak (`36×36px`).

### 5.4. Output Laporan Rekap PDF & Excel (`cetak_rekap.php`)
- Diakses dari `laporan_penjualan.php` (Admin & Kasir) dan `laporan_pembelian.php` (Admin) dengan membawa parameter filter tanggal aktif.
- **Mode PDF (`format=pdf`, default):**
  - Lembar A4 Landscape siap cetak/simpan PDF dengan banner header navy (`#1c385a`), judul + periode di kiri, **tabel matriks ringkasan KPI** di kanan, tabel data *zebra-striped* dengan kolom kunci beraksen steel-blue (`#95a7bc`), baris `TOTAL`, serta toolbar atas (`Simpan PDF / Cetak`, `Download Excel (.xls)`, `Kembali`) yang otomatis tersembunyi saat dicetak.
- **Mode Excel (`format=excel`):**
  - Mengunduh file `rekap_penjualan_<tgl>.xls` / `rekap_pengadaan_<tgl>.xls` berformat UTF-8 BOM dengan struktur banner, matriks ringkasan KPI, tabel data berwarna, dan baris total yang langsung rapi saat dibuka di Microsoft Excel / LibreOffice Calc.

---

## 6. Spesifikasi Responsivitas Lengkap (Responsive Requirements)

| Perangkat & Lebar Layar | Landing Page (`index.php`) | Admin & POS Suite | Portal Pelanggan (`portal/`) |
| :--- | :--- | :--- | :--- |
| **Desktop (`> 1024px`)** | Container `1160px`, Hero 2 kolom, Stats 4 kolom, Pricing 4 kolom, Bento `7+5` & `6+6`. | Sidebar `256px` (collapsible `72px`), KPI 4 kolom, POS 2 kolom (`1fr` + `420px`) setinggi viewport. | Container `1120px`, navbar 1 baris, kartu anabul 2–3 kolom, form 2 kolom. |
| **Tablet (`721px – 1024px`)** | Hero 1 kolom rata tengah, foto hero `max-width: 600px`, Stats 2 kolom, Pricing 2 kolom, Bento 1 kolom. | `≤ 1280px`: KPI 2 kolom. `≤ 1100px`: POS stack 1 kolom. `≤ 991px`: Sidebar jadi *drawer* geser dengan backdrop; topbar search disembunyikan. | Navbar wrap rapi, kartu anabul 2 kolom, form adaptif. |
| **Mobile (`421px – 720px`)** | Padding `16px`, Navbar `60px` tanpa nav links, logo kotak tetap `34×34px`, tombol CTA full-width vertikal, floating cards diperkecil di dalam sudut foto (`10px`), Stats 2 kolom kompak, Pricing 1 kolom, Footer rata tengah. | `≤ 640px`: KPI 1 kolom; `≤ 580px`: Quick launcher 1 kolom; tabel pakai `.table-responsive` scroll horizontal; kartu POS tetap `152px`. | Kartu anabul 1 kolom penuh tanpa overflow, avatar `52×52px` tetap rapi di kiri nama & tombol `Edit` di kanan, form modal 1 kolom, tombol full-width. |
| **Small Mobile (`≤ 420px`)** | Tombol ghost `Portal` di navbar disembunyikan agar logo + teks brand + `Masuk POS` tidak berdesakan. | Sama seperti mobile; tombol header membungkus rapi (`flex-wrap: wrap`). | Logo tetap kotak `36×36px` (`aspect-ratio: 1/1`), menu portal membungkus rapi. |

---

## 7. Persyaratan Non-Fungsional

- **Performa & Tanpa Dependensi Berat:** Seluruh export PDF/Excel, ikon SVG, dan interaksi UI berjalan ringan tanpa pustaka eksternal berat; gambar menggunakan format `.jpg` dengan `loading="lazy"` pada bagian bawah lipatan (*below the fold*).
- **Tema Dinamis:** Perubahan warna di `pengaturan.php` otomatis memperbarui `--color-primary` dan `--color-primary-dark` pada Landing Page, Admin/POS, maupun Portal Pelanggan melalui `assets/css/dynamic.php`.
- **Aksesibilitas & Kontras:** Kontras teks minimal WCAG AA di permukaan terang maupun gelap, dengan `aria-hidden="true"` pada ikon dekoratif dan `alt` deskriptif pada seluruh foto anabul.

---

## 8. Prompt Siap Pakai untuk Google Stitch

> Salin prompt di bawah ini ke **Google Stitch** bersamaan dengan file `DESIGN.md`:

```text
Design a responsive Indonesian SaaS & Pet Hotel web experience for "PetCare POS & Hotel Management" following the attached DESIGN.md (zero emojis — use crisp outline SVG icons and warm studio pet photography throughout).

Landing Page (index.php) inside a 1160px centered container (fully responsive down to 360px mobile):
1. Sticky frosted-glass navbar (68px desktop, 60px mobile): square Ocean Sky Blue paw logo badge (locked 1:1 aspect ratio) + "PetCare POS & Hotel Management", center links ("Pet Hotel", "Fitur Utama", "Portal Pelanggan" — hidden on mobile), right ghost button "Portal" and primary gradient button "Masuk POS".
2. Split 2-column Hero (1.08fr / 0.92fr, stacked centered on tablet/mobile) over a subtle 48px grid with sky-blue spotlight: left side has green live pill ("Platform Terpadu Pet Shop, Repack & Pet Hotel"), bold H1 "Kelola Pet Shop & Pet Hotel Lebih Cepat, Rapi, dan Otomatis", subtitle, 4 pet category chips with circular pet photo thumbnails (Kucing, Anjing, Kelinci, Ras Besar), 2 outline-icon CTA buttons (full-width stacked on mobile), and setup link; right side has a 4:3 studio photo of a ginger cat, golden retriever puppy, and white rabbit with 2 glassmorphic floating cards; below sits a 4-column glassmorphic stat strip (2-col on tablet/mobile).
3. Pet Hotel pricing section ("Pilihan Kamar Pet Hotel"): 4 equal-height cards (4-col desktop, 2-col tablet, 1-col mobile), each topped with a 16:10 pet photo and pet tag — Small Cozy Stay (Rp50.000/malam), Medium Comfort Stay (Rp75.000/malam), Large Spacious Stay (Rp110.000/malam), and featured dark slate VIP AC VIP Stay (Rp175.000/malam) with "PREMIUM AC" badge and outline checkmarks.
4. Features section ("Dirancang untuk Operasional Harian Tanpa Ribet") on a white band: 12-column asymmetric Bento Grid (7+5, 6+6; stacked on tablet/mobile) with outline SVG icon tiles and pill tags.
5. Bottom dark-slate-to-ocean-blue CTA banner with 4 overlapping circular pet photo avatars, subtle outline paw watermarks, and 2 CTA buttons (full-width stacked on mobile), followed by a clean responsive footer.
```
