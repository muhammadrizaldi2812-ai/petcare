<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';

$database = new Database();
$db = $database->getConnection();
$penjualan = new Penjualan($db);
$role = $_SESSION['user_role'];
$today = date('Y-m-d');

// Get filter parameters
$default_start_date = ($role === 'kasir') ? $today : date('Y-m-01');
$report_date = ($role === 'kasir') ? ($_GET['date'] ?? $today) : null;
$start_date = ($role === 'kasir') ? $report_date : ($_GET['start_date'] ?? $default_start_date);
$end_date = ($role === 'kasir') ? $report_date : ($_GET['end_date'] ?? $today);
$is_today_report = ($start_date === $today && $end_date === $today);

// Get laporan data
$stmt = $penjualan->getLaporanPenjualan($start_date, $end_date);
$revenue_breakdown = $penjualan->getRevenueBreakdown($start_date, $end_date);

$total_penjualan = 0;
$total_transaksi = 0;
$laporan_data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $total_penjualan += (float)$row['total_bayar'];
    $total_transaksi++;
    $laporan_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
</head>
<body>
    <div class="main-container">
        <?php 
        require_once 'sidebar.php'; 
        ?>
        <main class="main-content">
            <?php require_once 'topbar.php'; ?>

            <div class="content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title"><i class="bi bi-graph-up-arrow"></i> <?php echo $role === 'kasir' ? 'Laporan Penjualan Kasir' : 'Laporan Penjualan & Pet Hotel'; ?></h1>
                        <div class="breadcrumb-nav">Rekapitulasi omzet produk ritel dan tarif Pet Hotel</div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="data-card" style="margin-bottom: 25px;">
                    <div class="data-card-body">
                        <form method="GET" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                            <?php if ($role === 'kasir'): ?>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="date">Tanggal Transaksi</label>
                                <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($report_date); ?>" class="form-control" required>
                            </div>
                            <?php else: ?>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="start_date">Dari Tanggal</label>
                                <input type="date" id="start_date" name="start_date" value="<?php echo $start_date; ?>" class="form-control" required>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label for="end_date">Sampai Tanggal</label>
                                <input type="date" id="end_date" name="end_date" value="<?php echo $end_date; ?>" class="form-control" required>
                            </div>
                            <?php endif; ?>
                            <?php
                            $rekapParams = ($role === 'kasir')
                                ? ['type' => 'penjualan', 'date' => $report_date]
                                : ['type' => 'penjualan', 'start_date' => $start_date, 'end_date' => $end_date];
                            $pdfUrl = 'cetak_rekap.php?' . http_build_query($rekapParams);
                            $excelUrl = 'cetak_rekap.php?' . http_build_query($rekapParams + ['format' => 'excel']);
                            ?>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Filter Periode</button>
                            <a href="<?php echo htmlspecialchars($pdfUrl); ?>" target="_blank" class="btn btn-secondary"><i class="bi bi-file-earmark-pdf"></i> Cetak / PDF</a>
                            <a href="<?php echo htmlspecialchars($excelUrl); ?>" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
                        </form>
                    </div>
                </div>

                <!-- Ringkasan omzet kasir hanya ditampilkan untuk tanggal hari ini. -->
                <?php if ($role !== 'kasir' || $is_today_report): ?>
                <div class="stats-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr)) !important; margin-bottom: 25px;">
                    <div class="stat-card card-success">
                        <div class="stat-icon bg-success-soft">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                        <div class="stat-details">
                            <span class="stat-label"><?php echo $role === 'kasir' ? 'Total Omzet Hari Ini' : 'Total Omzet'; ?></span>
                            <div class="stat-value"><?php echo formatCurrency($total_penjualan); ?></div>
                        </div>
                    </div>
                    <div class="stat-card card-success">
                        <div class="stat-icon bg-success-soft">
                            <i class="bi bi-bag"></i>
                        </div>
                        <div class="stat-details">
                            <span class="stat-label">Omzet POS</span>
                            <div class="stat-value"><?php echo formatCurrency((float)($revenue_breakdown['omzet_produk'] ?? 0)); ?></div>
                        </div>
                    </div>
                    <div class="stat-card card-info">
                        <div class="stat-icon bg-info-soft">
                            <i class="bi bi-house-heart"></i>
                        </div>
                        <div class="stat-details">
                            <span class="stat-label">Omzet Penitipan</span>
                            <div class="stat-value"><?php echo formatCurrency((float)($revenue_breakdown['omzet_penitipan'] ?? 0)); ?></div>
                        </div>
                    </div>
                </div>
                <?php elseif ($role === 'kasir'): ?>
                    <div class="alert alert-info" style="margin-bottom: 25px;">
                        Menampilkan transaksi periode terpilih. Ringkasan omzet hanya tersedia untuk tanggal hari ini.
                    </div>
                <?php endif; ?>

                <!-- Laporan Table -->
                <div class="data-card">
                    <div class="data-card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>No. Faktur</th>
                                    <th>Tanggal</th>
                                    <th>Pelanggan</th>
                                    <th>Kasir</th>
                                    <th>Total Bayar</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($laporan_data)): ?>
                                    <tr>
                                        <td colspan="6" style="text-align: center; padding: 25px; color: #94a3b8;">
                                            Tidak ada data transaksi untuk rentang tanggal yang dipilih.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($laporan_data as $row): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($row['no_faktur']); ?></code></td>
                                        <td><?php echo formatTanggal($row['tgl_penjualan']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['nama_customer']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row['kasir']); ?></td>
                                        <td><strong><?php echo formatCurrency($row['total_bayar']); ?></strong></td>
                                        <td>
                                            <a href="struk.php?id=<?php echo $row['id_penjualan']; ?>" 
                                               class="btn btn-sm btn-info" target="_blank">Lihat Struk</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script src="assets/js/adminator.js"></script>
</body>
</html>
