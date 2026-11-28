<?php
require_once 'config/config.php';

// Redirect ke dashboard jika staf sudah login
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Solusi Terpadu Pet Shop, Salon & Hotel</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <style>
        .hero {
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white;
            padding: 80px 20px 60px 20px;
            text-align: center;
        }
        .hero h1 {
            font-size: 2.8rem;
            margin-bottom: 15px;
            font-weight: 800;
        }
        .hero p {
            font-size: 1.2rem;
            max-width: 750px;
            margin: 0 auto 30px auto;
            opacity: 0.95;
            line-height: 1.6;
        }
        .hero-btns {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        .btn-hero {
            background: white;
            color: #0284c7;
            padding: 14px 28px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 1.05rem;
            text-decoration: none;
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
            transition: transform 0.2s;
        }
        .btn-hero:hover {
            transform: translateY(-2px);
        }
        .btn-hero-outline {
            background: rgba(255,255,255,0.15);
            color: white;
            border: 2px solid white;
        }
        .btn-hero-outline:hover {
            background: white;
            color: #0284c7;
        }
        .features-grid {
            max-width: 1100px;
            margin: -40px auto 60px auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            padding: 0 20px;
            position: relative;
            z-index: 10;
        }
        .feature-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
            transition: transform 0.2s;
        }
        .feature-card:hover {
            transform: translateY(-4px);
        }
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 12px;
        }
        .feature-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
        }
        .feature-desc {
            font-size: 0.9rem;
            color: #64748b;
            line-height: 1.5;
        }
        .hotel-section {
            max-width: 1100px;
            margin: 0 auto 65px;
            padding: 0 20px;
        }
        .hotel-heading { text-align: center; margin-bottom: 28px; }
        .hotel-heading h2 { color: #0f172a; margin-bottom: 8px; }
        .hotel-heading p { color: #64748b; margin: 0; }
        .hotel-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }
        .hotel-card {
            background: white; border: 1px solid #e2e8f0; border-radius: 14px;
            padding: 24px; box-shadow: 0 8px 22px rgba(15,23,42,.05);
        }
        .hotel-card h3 { color: #0f172a; margin: 0 0 8px; }
        .hotel-price { color: #0284c7; font-size: 1.35rem; font-weight: 800; margin: 12px 0; }
        .hotel-price small { color: #64748b; font-size: .8rem; font-weight: 500; }
        .hotel-card p { color: #64748b; line-height: 1.5; min-height: 48px; }
        .hotel-card ul { color: #334155; padding-left: 20px; line-height: 1.8; margin-bottom: 0; }
    </style>
</head>
<body style="background: #f8fafc; margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
    <!-- Hero Banner -->
    <header class="hero">
        <div style="font-size: 3.5rem; margin-bottom: 10px;">🐾</div>
        <h1><?php echo APP_NAME; ?></h1>
        <p>
            Platform operasional untuk toko ritel pakan, pemecahan karung (*repack*), serta reservasi kamar inap (*pet hotel*) dengan kalkulasi denda penjemputan otomatis.
        </p>
        <div class="hero-btns">
            <a href="login.php" class="btn-hero">
                🛒 Masuk ke Sistem Kasir & Staf (POS)
            </a>
            <a href="portal/index.php" class="btn-hero btn-hero-outline">
                🌐 Buka Portal Mandiri Pelanggan
            </a>
            <a href="install.php" class="btn-hero btn-hero-outline" style="background: rgba(0,0,0,0.2); border-color: rgba(255,255,255,0.4);">
                ⚙️ Setup Database
            </a>
        </div>
    </header>

    <!-- Paket Pet Hotel -->
    <section class="hotel-section">
        <div class="hotel-heading">
            <h2>Pilihan Kamar Pet Hotel</h2>
            <p>Harga per malam. Pilih kamar sesuai ukuran dan kebutuhan anabul.</p>
        </div>
        <div class="hotel-grid">
            <article class="hotel-card">
                <h3>Cozy Stay — Small</h3>
                <div class="hotel-price">Rp50.000 <small>/ malam</small></div>
                <p>Kamar nyaman untuk anabul berukuran kecil.</p>
                <ul><li>Ruang istirahat pribadi</li><li>Tempat makan dan minum</li><li>Pembersihan area kamar</li></ul>
            </article>
            <article class="hotel-card">
                <h3>Comfort Stay — Medium</h3>
                <div class="hotel-price">Rp75.000 <small>/ malam</small></div>
                <p>Ruang lebih lega untuk anabul ukuran sedang.</p>
                <ul><li>Kamar lebih luas</li><li>Tempat makan dan minum</li><li>Pembersihan area kamar</li></ul>
            </article>
            <article class="hotel-card">
                <h3>Spacious Stay — Large</h3>
                <div class="hotel-price">Rp110.000 <small>/ malam</small></div>
                <p>Kamar ekstra lega untuk anabul berukuran besar.</p>
                <ul><li>Ruang gerak lebih luas</li><li>Tempat makan dan minum</li><li>Pembersihan area kamar</li></ul>
            </article>
            <article class="hotel-card">
                <h3>VIP Stay — VIP AC</h3>
                <div class="hotel-price">Rp175.000 <small>/ malam</small></div>
                <p>Penginapan premium dengan kenyamanan ekstra.</p>
                <ul><li>Kamar ber-AC</li><li>Tempat makan dan minum</li><li>Pembersihan area kamar</li></ul>
            </article>
        </div>
    </section>

    <!-- Fitur Utama -->
    <section class="features-grid">
        <div class="feature-card">
            <div class="feature-icon">🛒</div>
            <div class="feature-title">Kasir POS Hibrida & Repack</div>
            <div class="feature-desc">
                Transaksi penjualan ritel terintegrasi dengan pemecahan karung pakan besar ke kemasan eceran dan pencatatan susut gram otomatis.
            </div>
        </div>

        <div class="feature-card">
            <div class="feature-icon">🏨</div>
            <div class="feature-title">Pet Hotel & Denda Overstay</div>
            <div class="feature-desc">
                Reservasi kamar inap berbagai ukuran (Small hingga VIP), opsi pakan, serta perhitungan denda keterlambatan penjemputan otomatis per jam.
            </div>
        </div>

        <div class="feature-card">
            <div class="feature-icon">📱</div>
            <div class="feature-title">Portal Mandiri Pelanggan</div>
            <div class="feature-desc">
                Pendaftaran profil anabul, reservasi kamar, serta riwayat transaksi pelanggan.
            </div>
        </div>
    </section>

    <footer style="text-align: center; padding: 30px; color: #64748b; font-size: 0.9rem; border-top: 1px solid #e2e8f0;">
        &copy; <?php echo date('Y'); ?> <?php echo APP_NAME; ?>. Native PHP Modern Architecture • Separation of Concerns • ACID Transactions.
    </footer>
</body>
</html>
