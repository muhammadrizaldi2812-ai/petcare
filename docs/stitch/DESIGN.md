# Design System: PetCare POS & Hotel Management

Dokumen ini mendefinisikan sistem desain lengkap untuk seluruh antarmuka **PetCare POS & Hotel Management**, mencakup **Landing Page (`index.php`)**, **Admin & Kasir POS Suite**, **Portal Mandiri Pelanggan (`portal/`)**, serta **Output Laporan Rekap PDF & Excel (`cetak_rekap.php`)** — termasuk spesifikasi warna dinamis, ikonografi seragam, fotografi/upload foto anabul, dan tata letak responsif di Desktop, Tablet, dan Mobile.

---

## 1. Visual Theme & Atmosphere

**PetCare POS & Hotel Management** menggabungkan estetika **Clean Modern SaaS** dengan **Editorial Pet Photography** yang hangat dan ramah:

- **Mood & Tone:** Terang, lapang (*airy*), rapi, dan profesional. Kanvas abu-abu kebiruan sangat muda (*Cool Slate Tint* `#f8fafc`) dipadukan permukaan kartu putih bersih (`#ffffff`), aksen warna tema dinamis (**Ocean Sky Blue `#0284c7`** secara default), foto studio & foto asli anabul milik pelanggan, serta kontras **Deep Slate Dark (`#0f172a`)** pada elemen *featured anchor* (kartu **VIP AC**, **Bottom CTA**, dan **Portal Hero Banner**).
- **Surface Texture:** Area Hero `index.php` dan halaman `login.php` memakai pola grid halus `48px × 48px` dengan *radial fade mask* serta efek *spotlight* biru lembut yang mengikuti kursor.
- **Zero-Emoji & 100% Outline Iconography:** Seluruh antarmuka bebas emoji. **Semua ikon di seluruh aplikasi — termasuk seluruh menu sidebar (baik idle maupun aktif/diklik) — wajib menggunakan ikon vektor outline (line) yang seragam tanpa varian `-fill`.**
- **Uniform Action Colors:** Seluruh tombol aksi utama di Landing Page, Admin, Kasir POS (termasuk **Bayar & Cetak Nota**, **Terima Verifikasi Bayar**, **Lanjutkan ke Kasir POS**, **Selesaikan & Terbitkan Struk**), maupun Portal Pelanggan (termasuk **Daftar Akun**, **Simpan Anabul**, **Kirim Konfirmasi Pembayaran**, **Simpan Profil**) **seragam menggunakan warna tema utama (`--color-primary` / `--portal-primary`)**, tanpa tombol aksi berwarna hijau mencolok.

---

## 2. Color Palette & Roles

Seluruh warna primer dikelola terpusat melalui `assets/css/dynamic.php` berdasarkan pengaturan di `pengaturan.php` (`--color-primary`, `--color-primary-dark`, `--color-primary-soft`, `--color-primary-border`, `--portal-primary`, `--portal-primary-dark`, `--portal-primary-soft`).

### Neutral Surfaces & Text
| Token / Role | Nilai Default | Penggunaan |
| :--- | :--- | :--- |
| **Canvas (`--lp-bg` / `--bg-main`)** | `#f8fafc` | Latar utama halaman, footer, kartu bento |
| **Surface (`--lp-surface` / `--bg-surface`)** | `#ffffff` | Kartu pricing, kartu KPI, modal, form, panel POS |
| **Glass Navbar** | `rgba(248, 250, 252, 0.80)` + `blur(14px)` | Sticky navbar `index.php`, `topbar.php`, `portal-nav` |
| **Glass Floating Card** | `rgba(255, 255, 255, 0.92)` + `blur(12px)` | Floating badge di atas foto hero & stat cards |
| **Primary Ink (`--lp-ink` / `--text-primary`)** | `#0f172a` | Heading (H1–H3), nominal harga, label utama |
| **Secondary Ink** | `#334155` | Daftar fitur, isi tabel, teks sekunder |
| **Muted Ink (`--lp-muted` / `--text-muted`)** | `#64748b` | Subheadline, breadcrumb, caption, deskripsi |
| **Subtle Border (`--lp-border`)** | `#e2e8f0` | Garis batas kartu, divider, tabel |
| **Hover Border** | `#cbd5e1` | State hover kartu dan tombol sekunder |

### Brand, Semantic & Report Colors
| Role | Nilai / Token | Penggunaan |
| :--- | :--- | :--- |
| **Primary Theme** | `var(--color-primary)` (`#0284c7`) → `var(--color-primary-dark)` (`#0369a1`) | Seluruh tombol aksi utama (`btn-primary`, `.portal-btn`), brand icon, active sidebar, harga, stepper aktif |
| **Primary Soft Tint** | `var(--color-primary-soft)` (`rgba(2, 132, 199, 0.10)`) | Eyebrow pill, active portal link, soft icon tint, tab metode bayar aktif |
| **Semantic Status — Verified / Live** | `#10b981` / `#166534` (`#ecfdf5`) | Indikator kecil status positif: *live dot* Tracking, teks "Tepat Waktu", pill "Terverifikasi", checklist ringan (**bukan** tombol aksi utama) |
| **Semantic Status — Warning** | `#f59e0b` / `#b45309` (`#fffbeb`) | Badge `REPACK`, status `Booking` / `Menunggu Pembayaran` / `Menunggu Verifikasi`, peringatan ringan |
| **Semantic Status — Danger** | `#ef4444` / `#b91c1c` (`#fef2f2`) | Stok kritis (`≤ 5`), catatan alergi anabul, badge overstay, status `Ditolak`, tombol hapus/keluar |
| **Featured Dark Anchor** | `linear-gradient(180deg, #0f172a, #1e293b)` | Kartu **VIP AC** |
| **CTA / Portal Hero Gradient** | `linear-gradient(135deg, #0f172a, var(--color-primary-dark))` | Bottom CTA Banner & Banner Portal Pelanggan |
| **Executive Report Navy** | `#1c385a` (header) & `#92a4b8` (key/value) | Output laporan PDF & Excel (`cetak_rekap.php`) |

---

## 3. Typography Rules

- **Primary Font:** `'Plus Jakarta Sans'`, fallback `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`.
- **Monospace Font:** `'JetBrains Mono', 'Fira Code', 'Courier New', monospace` (nomor faktur `INV-...`, kode pembayaran `PAY-...`, kode SKU).
- **Numeric Alignment:** `font-variant-numeric: tabular-nums` pada angka mata uang, countdown timer, dan kolom laporan agar sejajar presisi.

### Type Scale (Desktop → Mobile)
| Elemen | Desktop | Mobile (`≤ 720px`) | Weight | Line Height |
| :--- | :--- | :--- | :--- | :--- |
| **Hero H1 (`index.php`)** | `clamp(2.15rem, 4.1vw, 3.25rem)` | `clamp(1.75rem, 7vw, 2.25rem)` | `800` | `1.10 – 1.14` |
| **Section H2** | `clamp(1.75rem, 3vw, 2.35rem)` | `1.6rem – 1.75rem` | `800` | `1.20` |
| **Admin Page Title** | `22px` | `19px – 20px` | `800` | `1.25` |
| **Pricing Amount** | `1.75rem` (`28px`) | `1.65rem` | `800` | `1.10` |
| **Stat Value (Hero / Admin)** | `1.35rem` / `25px` | `1.05rem` / `21px` | `800` | `1.20` |
| **Card Title (H3)** | `1.20rem – 1.25rem` | `1.10rem – 1.15rem` | `800` | `1.25` |
| **Body & Descriptions** | `0.88rem – 1.02rem` | `0.85rem – 0.94rem` | `400` | `1.55 – 1.70` |
| **Eyebrow / Tier / Badges** | `0.72rem – 0.78rem` | `0.70rem – 0.75rem` | `600 – 700` | `1.20` |

---

## 4. Iconography & Pet Photography System

### 4.1. Aturan Ikon (Zero-Emoji & 100% Outline)
- **Landing Page (`index.php`), Portal (`portal/`), Struk (`struk.php`), Rekap (`cetak_rekap.php`):** Menggunakan **inline SVG outline** (`stroke: currentColor; stroke-width: 1.9; fill: none; stroke-linecap: round; stroke-linejoin: round;`).
- **Admin & POS Suite (termasuk Sidebar):** Menggunakan **Bootstrap Icons outline (`bi-*`)** secara seragam di seluruh halaman (`sidebar.php`, `topbar.php`, `dashboard.php`, `penjualan.php`, `booking_inap.php`, `kandang.php`, `barang.php`, `customer.php`, `repack.php`, `stok.php`, `pengaturan.php`, `users.php`, `laporan_*.php`).
- **Sidebar (`sidebar.php` & `assets/js/adminator.js`):** Seluruh ikon menu sidebar tetap **outline murni** baik dalam kondisi normal, hover, maupun aktif (`.nav-link.active` dibedakan melalui latar gradasi tema primer + teks putih, bukan mengubah ikon ke fill).

### 4.2. Sistem Fotografi Anabul (Studio Default + Upload Foto Kustom)
1. **Foto Kustom Anabul (`uploads/hewan/`):**
   - Pelanggan (di `portal/my_pets.php`) maupun staf (di `customer.php`) dapat mengunggah foto asli anabul (`JPG`, `PNG`, `WEBP`, maks. 3 MB).
   - Helper terpusat `Hewan::getPhotoUrl($pet, $prefix)` otomatis menampilkan foto unggahan asli di **Profil Anabul (`portal/my_pets.php`)**, **Beranda Portal (`portal/index.php`)**, **Live Tracking (`portal/track.php`)**, **Master Pelanggan (`customer.php`)**, dan **Daftar Inap (`booking_inap.php`)**.
   - Jika belum ada foto kustom (atau foto kustom dihapus), sistem otomatis fallback ke foto studio default sesuai spesies.
2. **Aset Fotografi Studio Default (`assets/img/`):**
| File | Subjek & Gaya | Lokasi Penggunaan |
| :--- | :--- | :--- |
| `hero-pets.jpg` | Kucing oranye-putih, puppy Golden Retriever, & kelinci putih (4:3 studio terang) | Hero visual showcase kanan (`index.php`) |
| `pet-cat-cozy.jpg` | Kucing Scottish Fold di kamar minimalis nyaman | Kartu kamar **Small**, chip Kucing, floating card, fallback avatar kucing |
| `pet-dog-comfort.jpg` | Anjing Corgi tersenyum di lounge terang | Kartu kamar **Medium**, chip Anjing, fallback avatar hewan non-kucing |
| `pet-dog-large.jpg` | Anjing Golden Retriever di kamar luas | Kartu kamar **Large**, chip Ras Besar, avatar CTA |
| `pet-vip-suite.jpg` | Kucing Persia & kelinci putih di kamar VIP AC | Kartu kamar **VIP AC**, chip Kelinci, avatar CTA |

---

## 5. Component Specifications

### 5.1. Brand Logo Lock (Anti-Squish Square)
- **Landing (`.lp-brand-icon`) & Portal (`.portal-logo > span:first-child`):**
  - `width: 36px; height: 36px; min-width: 36px; min-height: 36px; aspect-ratio: 1 / 1; flex-shrink: 0;` (`34px × 34px` di mobile `≤ 720px`).
  - Teks nama brand di sebelahnya memakai `min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;` agar kotak logo tidak pernah tertekan menjadi persegi panjang di layar sempit.

### 5.2. Landing Page Components (`index.php`)
- **Split 2-Column Hero (`.lp-hero-grid`):** Rasio `1.08fr / 0.92fr` (`gap: 44px`). Kiri berisi status pill, H1, subheadline, 4 **Pet Category Chips** dengan avatar foto bulat `22×22px`, tombol CTA, dan link setup. Kanan berisi frame foto `4:3` (`border-radius: 24px`, `border: 4px solid #fff`) + 2 *floating glass cards* (`top-left` & `bottom-right`).
- **Pricing Cards (`.lp-plan`):** Header media foto `aspect-ratio: 16/10` dengan *hover zoom* `scale(1.06)` dan pill tag transparan gelap di kiri bawah foto. Kartu **VIP AC** menggunakan gradasi gelap `#0f172a → #1e293b` + badge `PREMIUM AC` di pojok kanan atas foto.
- **Bento Grid (`.lp-bento-grid`):** 12 kolom asimetris (Baris 1: `7 + 5`, Baris 2: `6 + 6`). Setiap kartu memiliki icon box `48×48px` berisi SVG outline `22×22px`.
- **Bottom CTA Banner (`.lp-cta-box`):** Deretan 4 avatar foto anabul (`48×48px`, overlap `-12px`) di atas judul + watermark SVG paw outline transparan (`opacity: 0.08`).

### 5.3. Kasir POS Hibrida (`penjualan.php`) & Pet Hotel Front-Desk (`booking_inap.php`)
- **Layout 2 Kolom POS (`.pos-layout`):** `grid-template-columns: 1fr 420px; gap: 20px; height: calc(100vh - 124px);`.
- **Kartu Produk Fixed Height (`.product-grid` & `.product-item-card`):**
  - Grid memakai `grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); grid-auto-rows: 152px; align-content: start;`.
  - Setiap `.product-item-card` dikunci di `height: 152px` (`display: flex; flex-direction: column; justify-content: space-between;`); klik kartu langsung menambah item ke keranjang.
  - Tombol submit pembayaran **Bayar & Cetak Nota** menggunakan `btn btn-primary` (seragam warna tema).
- **Panel Verifikasi Pembayaran Online (`booking_inap.php`):**
  - Muncul otomatis di atas daftar reservasi jika ada pembayaran berstatus `Menunggu_Verifikasi`, menampilkan kode `PAY-...`, pelanggan/anabul, metode/channel, nominal, tombol lihat bukti, serta tombol **Terima** (`btn-primary`) dan **Tolak** (`btn-danger`).
- **Modal Kalkulasi Check-Out Adaptif (`booking_inap.php` `#checkoutModal`):**
  - Jika `denda === 0 && sisaBayar <= 0` → menampilkan 1 tombol utama **`Selesaikan & Terbitkan Struk`** (`btn-primary`, menerbitkan struk otomatis tanpa perlu masuk POS).
  - Jika `denda > 0` atau `sisaBayar > 0` → menampilkan 1 tombol utama **`Lanjutkan Bayar Denda ke POS`** / **`Lanjutkan ke Kasir POS`** (`btn-primary`, membawa tagihan ke POS Minimart).

### 5.4. Portal Mandiri Pelanggan Components (`portal/`)
- **Navbar Portal (`portal-nav`):** 7 tautan utama (`Beranda`, `Anabul Saya`, `Live Tracking`, `Booking Online`, `Pembayaran`, `Riwayat Struk`, `Profil`) + `Keluar`.
- **Profil Anabul (`portal/my_pets.php`):**
  - Grid responsif `minmax(min(100%, 300px), 1fr)`.
  - Avatar foto anabul `56×56px` (`border-radius: 14px`) dapat diklik untuk membuka **Photo Lightbox Modal** ukuran penuh.
  - Modal Tambah/Edit memiliki area **Upload Foto Anabul** dengan **live preview thumbnail** + opsi *Hapus foto kustom*, serta input dinamis **"Sebutkan Spesies Hewan"** (`#spesiesLainnyaWrap`) yang otomatis muncul dan wajib diisi saat memilih spesies `Lainnya`.
- **Live Tracking (`portal/track.php`):**
  - Strip KPI 3 kartu, kartu penitipan aktif dengan avatar foto anabul, **4-Step Visual Progress Bar** (`1. Booking` → `2. Check-In & Dirawat` → `3. Pelunasan` → `4. Selesai`), panel jadwal + estimasi biaya + live countdown timer (berubah merah bila overstay), dan **Timeline Kondisi Harian** dari staf.
- **Pembayaran Online (`portal/pembayaran.php`):**
  - Layout 2 kolom (`1.15fr / 0.85fr`): kiri berupa form pembayaran dengan *Bill Preview Card*, pemilih jenis bayar (`Pelunasan` / `DP 50%`), input nominal bebas kelipatan `Rp 1` (`min="1" step="1"`), 3 tab metode (`QRIS` dengan SVG QR + `Transfer Bank` dengan tombol Salin rekening + `E-Wallet`), dan upload bukti transfer; kanan berupa daftar riwayat status pembayaran online (`Menunggu Verifikasi`, `Terverifikasi`, `Ditolak`).
- **Profil Pemilik Akun (`portal/profil.php`):**
  - Layout 2 kolom: kiri kartu **Edit Profil Pemilik** (avatar inisial, nama, telepon, email pemulihan, alamat); kanan kartu **Keamanan & Ubah Password** serta kartu **Privasi Riwayat Transaksi** (*Bersihkan Tampilan Riwayat* & *Tampilkan Kembali*).

### 5.5. Executive Report Layout (`cetak_rekap.php` — PDF & Excel)
- **Top Navy Banner (`#1c385a`):** Nama toko (sudah didekode aman dari `&amp;`) + ikon SVG paw outline di kiri, label dokumen & timestamp cetak di kanan.
- **Header Ringkasan 2 Kolom:** Judul laporan & periode di kiri; **Matriks Ringkasan KPI** (label `#ffffff` + nilai `#92a4b8`) di kanan.
- **Tabel Utama:** Header `#1c385a` teks putih, kolom kunci `No. Faktur` berlatar `#95a7bc`, baris selang-seling (`#ffffff` / `#eef2f6`), angka rata kanan (`tabular-nums`), dan footer **TOTAL** `#1c385a`.
- **Print Media (`@page`):** `size: A4 landscape; margin: 10mm;`, toolbar disembunyikan (`display: none`), `-webkit-print-color-adjust: exact` aktif.

---

## 6. Responsive Layout & Breakpoint Matrix

### 6.1. Landing Page (`index.php`)
| Breakpoint | Navbar | Hero & Visual | Stats Strip | Pet Hotel Grid | Bento Grid | CTA & Footer |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Desktop (`> 1024px`)** | `68px`, 3 nav links + `Portal` & `Masuk POS`, logo `36×36px` | Split 2 kolom (`1.08fr / 0.92fr`), floating cards di tepi foto (`-16px`) | 4 kolom (`gap: 16px`) | 4 kolom sejajar (`gap: 20px`) | 12 kolom (`7+5`, `6+6`) | CTA tombol sejajar horizontal; Footer 1 baris *space-between* |
| **Tablet (`721px – 1024px`)** | Sama seperti desktop | Stack 1 kolom rata tengah (`max-width: 720px`), foto `max-width: 600px` | 2 kolom | 2 kolom | 1 kolom penuh (`span 12`) | CTA sejajar; Footer wrap halus |
| **Mobile (`421px – 720px`)** | `60px`, padding `16px`, nav links hidden, logo tetap kotak `34×34px` | H1 fluid, CTA stack full-width (`100%`), floating cards masuk ke dalam sudut foto (`10px`) | 2 kolom kompak | 1 kolom (`gap: 16px`) | 1 kolom | CTA tombol full-width vertikal; Footer stack rata tengah |
| **Small Mobile (`≤ 420px`)** | Tombol ghost `Portal` disembunyikan agar brand + `Masuk POS` lega | Sama seperti mobile | 2 kolom kompak | 1 kolom | 1 kolom | Sama seperti mobile |

### 6.2. Admin & Kasir POS Suite (`assets/css/style.css` & `penjualan.php`)
| Breakpoint | Sidebar & Shell | Topbar | KPI Stat Grid | Quick Launcher | Kasir POS (`penjualan.php`) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Desktop (`> 1280px`)** | Sidebar tetap `256px` (bisa collapse ke `72px` via `localStorage`) | `68px` sticky, search bar `270px`, tanggal, tombol Portal, profil | 4 kolom (`gap: 20px`) | 4 kolom | 2 kolom (`1fr` katalog + `420px` keranjang), kartu produk `152px` |
| **Laptop (`992px – 1280px`)** | Sidebar `256px` / `72px` | Sama seperti desktop | 2 kolom | 4 kolom (`≤ 1024px` jadi 2 kolom) | `≤ 1100px`: stack 1 kolom (`height: auto`) |
| **Tablet & Mobile (`≤ 991px`)** | Sidebar jadi *off-canvas drawer* dengan backdrop gelap; `.main-content` `margin-left: 0` | Padding `0 16px`, `.topbar-search` disembunyikan | 2 kolom (`≤ 640px` jadi 1 kolom) | 2 kolom (`≤ 580px` jadi 1 kolom) | 1 kolom, `.table-responsive` scroll horizontal |

### 6.3. Portal Mandiri Pelanggan (`assets/css/portal.css` & `portal/*.php`)
| Breakpoint | Portal Navbar | Grid Kartu & Tracking | Form, Pembayaran & Profil |
| :--- | :--- | :--- | :--- |
| **Desktop (`> 860px`)** | 1 baris sticky glass (`68px`), logo kotak `36×36px` + 7 menu + Keluar | Multi-kolom (`my_pets`, `index`), 2 kolom body pada `track.php`, `pembayaran.php`, `profil.php` | Form 2 kolom (`.portal-form-row`) |
| **Mobile (`≤ 768px`)** | Logo di atas + menu wrap rapi di bawah, logo tetap `36×36px` kotak | 1 kolom penuh tanpa horizontal overflow, avatar anabul tetap `56×56px` di kiri + nama di tengah + tombol Edit di kanan | Form, pembayaran, dan profil stack 1 kolom; tombol aksi full-width |

---

## 7. Design System Guardrails (Do's & Don'ts)

### Do's
- Pertahankan **nol emoji** dan **100% ikon outline (line)** di seluruh UI — termasuk seluruh menu sidebar (tidak ada ikon `-fill`).
- Gunakan **CSS variables tema dinamis (`var(--color-primary)` / `var(--portal-primary)`)** pada seluruh tombol aksi utama agar perubahan warna di `pengaturan.php` seragam di semua halaman.
- Gunakan `Hewan::getPhotoUrl()` untuk menampilkan foto asli unggahan anabul dengan fallback otomatis ke aset studio.
- Kunci ukuran logo brand (`aspect-ratio: 1 / 1; flex-shrink: 0`) dan tinggi kartu produk POS (`152px`, `align-content: start`).
- Pastikan seluruh laporan rekap dicetak/diekspor melalui `cetak_rekap.php` dan seluruh tabel data dibungkus `.table-responsive`.

### Don'ts
- Jangan memakai warna hijau (`btn-success` / `#10b981`) untuk tombol aksi utama (Daftar, Bayar, Terima, Lanjutkan ke POS) — gunakan `btn-primary` / `.portal-btn`.
- Jangan memakai ikon `-fill` di sidebar atau halaman mana pun.
- Jangan menampilkan tombol "+ Tambah" terpisah di dalam kartu produk POS `penjualan.php` (klik kartu langsung menambah item).
- Jangan menaruh `<img>` dengan `width: 100%; height: 100%` di dalam flex heading tanpa dimensi tetap.
