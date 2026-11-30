<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Penjualan.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$penjualanModel = new Penjualan($db);

$customer_id = $_SESSION['customer_id'];
$history = array_values(array_filter($penjualanModel->getCustomerHistory($customer_id), function ($h) {
    return empty($h['hidden_by_customer']);
}));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi & Struk - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <div class="portal-menu">
            <a href="index.php" class="portal-link">Beranda</a>
            <a href="my_pets.php" class="portal-link">Anabul Saya</a>
            <a href="track.php" class="portal-link">Live Tracking</a>
            <a href="booking.php" class="portal-link">Booking Online</a>
            <a href="pembayaran.php" class="portal-link">Pembayaran</a>
            <a href="riwayat.php" class="portal-link active">Riwayat Struk</a>
            <a href="profil.php" class="portal-link">Profil</a>
            <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
        </div>
    </nav>

    <div class="portal-container">
        <div class="portal-page-header">
            <div>
                <h2>Arsip Transaksi &amp; Struk Digital</h2>
                <p>Lihat arsip pembelian produk dan penginapan anabul Anda.</p>
            </div>
        </div>

        <div class="portal-card">
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>No. Faktur</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Total Pembayaran</th>
                            <th style="text-align: right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                        <tr>
                            <td><code><?php echo htmlspecialchars($h['no_faktur']); ?></code></td>
                            <td><?php echo formatTanggal($h['tgl_penjualan']); ?></td>
                            <td><?php echo htmlspecialchars($h['kasir']); ?></td>
                            <td><strong><?php echo formatCurrency($h['total_bayar']); ?></strong></td>
                            <td style="text-align: right;">
                                <a href="../struk.php?id=<?php echo (int)$h['id_penjualan']; ?>&amp;view=customer" target="_blank" class="portal-btn" style="padding: 7px 14px; font-size: 0.84rem;">
                                    Buka Struk Digital ↗
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>

                        <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #94a3b8; padding: 32px;">
                                Belum ada riwayat transaksi tercatat untuk akun Anda.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
