# Design System: PetCare POS & Hotel Management

Dokumen ini mendefinisikan sistem desain lengkap untuk seluruh antarmuka **PetCare POS & Hotel Management**, mencakup **Landing Page (`index.php`)**, **Admin & Kasir POS Suite**, **Portal Mandiri Pelanggan (`portal/`)**, serta **Output Laporan Rekap PDF & Excel (`cetak_rekap.php`)** — termasuk spesifikasi tata letak responsif di Desktop, Tablet, dan Mobile.

---

## 1. Visual Theme & Atmosphere

**PetCare POS & Hotel Management** menggabungkan estetika **Clean Modern SaaS** dengan **Editorial Pet Photography** yang hangat dan ramah:

- **Mood & Tone:** Terang, lapang (*airy*), rapi, dan profesional. Kanvas abu-abu kebiruan sangat muda (*Cool Slate Tint* `#f8fafc`) dipadukan permukaan kartu putih bersih (`#ffffff`), aksen **Ocean Sky Blue (`#0284c7`)**, foto studio hewan peliharaan (kucing, anjing, kelinci) bernuansa cerah, serta kontras **Deep Slate Dark (`#0f172a`)** pada elemen *featured anchor* (kartu **VIP AC**, **Bottom CTA**, dan **Portal Hero Banner**).
- **Surface Texture:** Area Hero `index.php` dan halaman `login.php` memakai pola grid halus `48px × 48px` dengan *radial fade mask* serta efek *spotlight* biru lembut yang mengikuti kursor.
- **Zero-Emoji Iconography:** Seluruh antarmuka bebas emoji. Semua elemen ikon menggunakan **ikon vektor outline (line)** yang tajam dan seragam — dengan interaksi khusus **outline → fill** pada menu navigasi **sidebar** saat aktif atau diklik.

---

## 2. Color Palette & Roles

Warna primer mendukung *dynamic theme override* dari database pengaturan (`assets/css/dynamic.php` via `--color-primary` dan `--color-primary-dark`).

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
| Role | Nilai | Penggunaan |
| :--- | :--- | :--- |
| **Ocean Primary** | `#0284c7` → `#0369a1` | Tombol primary, brand icon, active sidebar, harga |
| **Bright Sky / Electric Sky** | `#0ea5e9` / `#38bdf8` | Gradasi teks hero, badge `PREMIUM AC`, aksen kartu VIP |
| **Primary Soft Tint** | `rgba(2, 132, 199, 0.10)` / `#e0f2fe` | Eyebrow pill, active portal link, soft icon tint |
| **Success Emerald** | `#10b981` / `#059669` (`#ecfdf5`) | Live dot, checklist light card, tombol Bayar, omzet |
| **Warning Amber** | `#f59e0b` / `#d97706` (`#fffbeb`) | Badge `REPACK`, okupansi kamar, peringatan ringan |
| **Danger Rose** | `#ef4444` / `#dc2626` (`#fef2f2`) | Stok kritis (`≤ 5`), alergi anabul, overstay, logout |
| **Featured Dark Anchor** | `linear-gradient(180deg, #0f172a, #1e293b)` | Kartu **VIP AC** |
| **CTA / Portal Hero Gradient** | `linear-gradient(135deg, #0f172a, #0369a1)` | Bottom CTA Banner & Banner Portal Pelanggan |
| **Executive Report Navy** | `#1c385a` (header) & `#92a4b8` (key/value) | Output laporan PDF & Excel (`cetak_rekap.php`) |

---

## 3. Typography Rules

- **Primary Font:** `'Plus Jakarta Sans'`, fallback `-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`.
- **Monospace Font:** `'JetBrains Mono', 'Fira Code', 'Courier New', monospace` (nomor faktur, kode SKU).
- **Numeric Alignment:** `font-variant-numeric: tabular-nums` pada angka mata uang dan laporan agar kolom sejajar presisi.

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

### 4.1. Aturan Ikon (Zero-Emoji & Outline Consistency)
- **Landing Page (`index.php`), Portal (`portal/`), Struk (`struk.php`), Rekap (`cetak_rekap.php`):** Menggunakan **inline SVG outline** (`stroke: currentColor; stroke-width: 1.9; fill: none; stroke-linecap: round; stroke-linejoin: round;`).
- **Admin & POS Suite:** Menggunakan **Bootstrap Icons outline (`bi-*`)** secara seragam di seluruh halaman (`dashboard.php`, `penjualan.php`, `booking_inap.php`, `kandang.php`, `barang.php`, `customer.php`, `repack.php`, `stok.php`, `pengaturan.php`, `users.php`, `laporan_*.php`).
- **Interaksi Khusus Sidebar (`assets/js/adminator.js`):**
  - Default seluruh menu sidebar memakai ikon **outline** (`bi-grid-1x2`, `bi-cart3`, `bi-building`, `bi-people`, `bi-box-seam`, `bi-tags`, `bi-door-open`, `bi-folder2-open`, `bi-truck`, `bi-shield-lock`).
  - Saat menu berada pada halaman aktif (`.nav-link.active`) atau saat diklik, ikon pada menu tersebut otomatis berganti ke varian **fill** (`bi-*-fill`). Interaksi ini **khusus hanya pada sidebar**; tombol/ikon lain tetap outline.

### 4.2. Aset Fotografi Anabul (`assets/img/`)
| File | Subjek & Gaya | Lokasi Penggunaan |
| :--- | :--- | :--- |
| `hero-pets.jpg` | Kucing oranye-putih, puppy Golden Retriever, & kelinci putih (4:3 studio terang) | Hero visual showcase kanan (`index.php`) |
| `pet-cat-cozy.jpg` | Kucing Scottish Fold di kamar minimalis nyaman | Kartu kamar **Small**, chip Kucing, floating card, avatar kucing (portal & admin) |
| `pet-dog-comfort.jpg` | Anjing Corgi tersenyum di lounge terang | Kartu kamar **Medium**, chip Anjing, avatar anjing (portal & admin) |
| `pet-dog-large.jpg` | Anjing Golden Retriever di kamar luas | Kartu kamar **Large**, chip Ras Besar, avatar CTA |
| `pet-vip-suite.jpg` | Kucing Persia & kelinci putih di kamar VIP AC | Kartu kamar **VIP AC**, chip Kelinci, avatar hewan lain |

---

## 5. Component Specifications

### 5.1. Brand Logo Lock (Anti-Squish Square)
- **Landing (`.lp-brand-icon`) & Portal (`.portal-logo > span:first-child`):**
  - `width: 36px; height: 36px; min-width: 36px; min-height: 36px; aspect-ratio: 1 / 1; flex-shrink: 0;` (`34px × 34px` di mobile `≤ 720px`).
  - Teks nama brand di sebelahnya memakai `min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;` agar kotak logo tidak pernah tertekan menjadi persegi panjang di layar sempit.

### 5.2. Landing Page Components (`index.php`)
- **Split 2-Column Hero (`.lp-hero-grid`):** Rasio `1.08fr / 0.92fr` (`gap: 44px`). Kiri berisi status pill, H1, subheadline, 4 **Pet Category Chips** dengan avatar foto bulat `22×22px`, tombol CTA, dan link setup. Kanan berisi frame foto `4:3` (`border-radius: 24px`, `border: 4px solid #fff`) + 2 *floating glass cards* (`top-left` & `bottom-right`).
- **Pricing Cards (`.lp-plan`):** Header media foto `aspect-ratio: 16/10` dengan *hover zoom* `scale(1.06)` dan pill tag transparan gelap di kiri bawah foto. Kartu **VIP AC** menggunakan gradasi gelap `#0f172a → #1e293b` + badge `PREMIUM AC` di pojok kanan atas foto (`top: 12px; right: 12px`).
- **Bento Grid (`.lp-bento-grid`):** 12 kolom asimetris (Baris 1: `7 + 5`, Baris 2: `6 + 6`). Setiap kartu memiliki icon box `48×48px` (`linear-gradient(135deg, #f0f9ff, #ffffff)`) berisi SVG outline `22×22px`.
- **Bottom CTA Banner (`.lp-cta-box`):** Deretan 4 avatar foto anabul (`48×48px`, overlap `-12px`) di atas judul + watermark SVG paw outline transparan (`opacity: 0.08`) di sudut kiri atas & kanan bawah.

### 5.3. Kasir POS Hibrida (`penjualan.php`)
- **Layout 2 Kolom (`.pos-layout`):** `grid-template-columns: 1fr 420px; gap: 20px; height: calc(100vh - 124px);`.
- **Kartu Produk Fixed Height (`.product-grid` & `.product-item-card`):**
  - Grid memakai `grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); grid-auto-rows: 152px; align-content: start;`.
  - Setiap `.product-item-card` dikunci di `height: 152px` dengan `display: flex; flex-direction: column; justify-content: space-between;` (tanpa tombol "Tambah" tambahan — klik kartu langsung menambahkan ke keranjang).
  - Hasil filter/pencarian (`kasir.js`) wajib mempertahankan `display: flex` agar saat hanya tampil 1 baris atau 1 produk, tinggi kartu tetap proporsional dan tidak melar ke bawah.

### 5.4. Kartu Profil Anabul Portal (`portal/my_pets.php` & `portal/index.php`)
- **Grid Responsif:** `grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr))` (`280px` di Beranda Portal) agar tidak pernah overflow di layar sempit.
- **Header Kartu:** Avatar foto anabul kotak membulat (`52×52px` di *Anabul Saya*, `48×48px` di *Beranda*, `border-radius: 12–14px`, `object-fit: cover`, `flex-shrink: 0`) di sisi kiri, Nama + Spesies/Ras di tengah (`min-width: 0`), dan tombol **Edit** atau badge berat di sisi kanan (`flex-shrink: 0`).

### 5.5. Executive Report Layout (`cetak_rekap.php` — PDF & Excel)
- **Top Navy Banner (`#1c385a`):** Nama toko + ikon SVG paw outline di kiri, label dokumen & timestamp cetak di kanan.
- **Header Ringkasan 2 Kolom:** Judul laporan & periode di kiri; **Matriks Ringkasan KPI** (sel label putih `#ffffff` + sel nilai steel-blue `#92a4b8`) di kanan.
- **Tabel Utama:** Header `#1c385a` teks putih, kolom kunci `No. Faktur` berlatar `#95a7bc`, baris selang-seling (`#ffffff` / `#eef2f6`), angka rata kanan (`tabular-nums`), dan footer **TOTAL** `#1c385a`.
- **Print Media (`@page`):** `size: A4 landscape; margin: 10mm;`, toolbar disembunyikan (`display: none`), `-webkit-print-color-adjust: exact` aktif.

---

## 6. Responsive Layout & Breakpoint Matrix

### 6.1. Landing Page (`index.php`)
| Breakpoint | Navbar | Hero & Visual | Stats Strip | Pet Hotel Grid | Bento Grid | CTA & Footer |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Desktop (`> 1024px`)** | `68px`, 3 nav links + `Portal` & `Masuk POS`, logo `36×36px` | Split 2 kolom (`1.08fr / 0.92fr`), teks rata kiri, floating cards di luar tepi foto (`-16px`) | 4 kolom (`gap: 16px`) | 4 kolom sejajar (`gap: 20px`) | 12 kolom (`7+5`, `6+6`) | CTA tombol sejajar horizontal; Footer 1 baris *space-between* |
| **Tablet (`721px – 1024px`)** | Sama seperti desktop | Stack 1 kolom, teks rata tengah (`max-width: 720px`), foto hero centered (`max-width: 600px`) | 2 kolom | 2 kolom | 1 kolom penuh (`span 12`) | CTA sejajar; Footer wrap halus |
| **Mobile (`421px – 720px`)** | `60px`, padding `16px`, nav links hidden, logo tetap kotak `34×34px`, tombol aksi ringkas | Padding `36px 0 40px`, H1 fluid, tombol CTA stack full-width (`100%`), floating cards masuk ke dalam sudut foto (`10px`) & diperkecil | 2 kolom kompak (`gap: 10px`, padding `14px`) | 1 kolom (`gap: 16px`) | 1 kolom, padding kartu `22px 18px` | CTA tombol full-width vertikal, avatar `40×40px`; Footer stack rata tengah |
| **Small Mobile (`≤ 420px`)** | Tombol ghost `Portal` disembunyikan agar brand + `Masuk POS` lega | Sama seperti mobile | 2 kolom kompak | 1 kolom | 1 kolom | Sama seperti mobile |

### 6.2. Admin & Kasir POS Suite (`assets/css/style.css` & `penjualan.php`)
| Breakpoint | Sidebar & Shell | Topbar | KPI Stat Grid | Quick Launcher | Kasir POS (`penjualan.php`) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Desktop (`> 1280px`)** | Sidebar tetap `256px` (bisa collapse ke `72px` via `localStorage`) | `68px` sticky, search bar `270px` (expand `320px`), tanggal, tombol Portal, profil | 4 kolom (`gap: 20px`) | 4 kolom | 2 kolom (`1fr` katalog + `420px` keranjang), tinggi `calc(100vh - 124px)`, kartu produk `152px` |
| **Laptop / Small Desktop (`992px – 1280px`)** | Sidebar `256px` / `72px` | Sama seperti desktop | 2 kolom | 4 kolom (`≤ 1024px` jadi 2 kolom) | `≤ 1100px`: stack 1 kolom (katalog di atas, keranjang di bawah, `height: auto`) |
| **Tablet & Mobile (`≤ 991px`)** | Sidebar jadi *off-canvas drawer* (`translateX(-100%)` → `0`) dengan backdrop gelap; `.main-content` `margin-left: 0` | Padding `0 16px`, `.topbar-search` disembunyikan | 2 kolom (`≤ 640px` jadi 1 kolom) | 2 kolom (`≤ 580px` jadi 1 kolom) | 1 kolom, `.table-responsive` scroll horizontal |

### 6.3. Portal Mandiri Pelanggan (`assets/css/portal.css` & `portal/*.php`)
| Breakpoint | Portal Navbar | Grid Profil Anabul | Form & Modal |
| :--- | :--- | :--- | :--- |
| **Desktop (`> 768px`)** | 1 baris sticky glass (`68px`), logo kotak `36×36px` + 5 menu | Multi-kolom otomatis (`minmax(min(100%, 300px), 1fr)`) | Form 2 kolom (`.portal-form-row`) |
| **Mobile (`≤ 768px`)** | Logo di atas + menu wrap rapi di bawah, logo tetap `36×36px` kotak | 1 kolom penuh tanpa horizontal overflow, avatar anabul tetap `52×52px` di kiri + nama di tengah + tombol Edit di kanan | Form stack 1 kolom, tombol aksi full-width |

---

## 7. Design System Guardrails (Do's & Don'ts)

### Do's
- Pertahankan **nol emoji** di seluruh UI; gunakan SVG outline (`index.php` / `portal/`) atau Bootstrap Icons outline (`admin/POS`), dengan efek **outline → fill hanya di sidebar**.
- Pertahankan **foto anabul asli** pada hero, 4 kartu kamar Pet Hotel, avatar CTA, dan avatar profil anabul.
- Kunci ukuran logo brand (`aspect-ratio: 1 / 1; flex-shrink: 0`) dan tinggi kartu produk POS (`152px`, `align-content: start`) agar tidak terdistorsi di kondisi ekstrem.
- Pastikan seluruh tabel data dibungkus `.table-responsive` dan laporan rekap dicetak melalui `cetak_rekap.php` (bukan `window.print()` halaman dashboard).

### Don'ts
- Jangan menampilkan tombol "+ Tambah" terpisah di dalam kartu produk POS `penjualan.php` (klik kartu langsung menambah item).
- Jangan menaruh `<img>` dengan `width: 100%; height: 100%` di dalam flex heading tanpa wadah dimensi tetap (akan mendorong teks & tombol keluar kartu di mobile).
- Jangan menggunakan warna neon atau oranye mencolok yang bertabrakan dengan identitas **Ocean Sky Blue (`#0284c7`) & Deep Slate (`#0f172a`)**.
