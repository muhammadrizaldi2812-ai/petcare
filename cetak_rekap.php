<?php
require_once 'config/config.php';

$type = $_GET['type'] ?? 'penjualan';
$format = $_GET['format'] ?? 'pdf'; // 'pdf' (print-ready A4) or 'excel' (.xls download)

if ($type === 'pembelian') {
    requireRole(['admin']);
} else {
    $type = 'penjualan';
    requireRole(['admin', 'kasir']);
}

$database = new Database();
$db = $database->getConnection();

$role = $_SESSION['user_role'];
$userName = $_SESSION['nama_lengkap'] ?? ($_SESSION['username'] ?? 'Staf');
$today = date('Y-m-d');

// Ambil nama toko dari pengaturan jika tersedia
$namaToko = APP_NAME;
try {
    $stmtSet = $db->prepare("SELECT nilai FROM pengaturan WHERE kunci = 'nama_toko' LIMIT 1");
    $stmtSet->execute();
    $setRow = $stmtSet->fetch(PDO::FETCH_ASSOC);
    if (!empty($setRow['nilai'])) {
        $namaToko = html_entity_decode($setRow['nilai'], ENT_QUOTES, 'UTF-8');
    }
} catch (Exception $e) {
    // fallback ke APP_NAME
}
$namaToko = html_entity_decode(html_entity_decode($namaToko, ENT_QUOTES, 'UTF-8'), ENT_QUOTES, 'UTF-8');

$rows = [];
$summaryPairs = [];
$reportTitle = '';
$filePrefix = '';

if ($type === 'penjualan') {
    require_once 'models/Penjualan.php';
    $penjualan = new Penjualan($db);

    $defaultStart = ($role === 'kasir') ? $today : date('Y-m-01');
    $reportDate = ($role === 'kasir') ? ($_GET['date'] ?? $today) : null;
    $start_date = ($role === 'kasir') ? $reportDate : ($_GET['start_date'] ?? $defaultStart);
    $end_date = ($role === 'kasir') ? $reportDate : ($_GET['end_date'] ?? $today);

    $stmt = $penjualan->getLaporanPenjualan($start_date, $end_date);
    $breakdown = $penjualan->getRevenueBreakdown($start_date, $end_date);

    $totalOmzet = 0;
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $totalOmzet += (float)$r['total_bayar'];
        $rows[] = $r;
    }

    $totalTransaksi = count($rows);
    $avgTransaksi = $totalTransaksi > 0 ? ($totalOmzet / $totalTransaksi) : 0;
    $omzetProduk = (float)($breakdown['omzet_produk'] ?? 0);
    $omzetPenitipan = (float)($breakdown['omzet_penitipan'] ?? 0);

    $reportTitle = ($role === 'kasir') ? 'Rekap Laporan Penjualan Kasir' : 'Rekap Laporan Penjualan & Pet Hotel';
    $filePrefix = 'rekap_penjualan';

    $summaryPairs = [
        ['Total Transaksi', $totalTransaksi . ' Faktur', 'Total Omzet', formatCurrency($totalOmzet)],
        ['Omzet Produk POS', formatCurrency($omzetProduk), 'Omzet Pet Hotel', formatCurrency($omzetPenitipan)],
        ['Rata-rata / Faktur', formatCurrency($avgTransaksi), 'Dicetak Oleh', $userName . ' (' . ucfirst($role) . ')'],
    ];
} else {
    require_once 'models/Pembelian.php';
    $pembelianModel = new Pembelian($db);

    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? $today;

    $stmt = $pembelianModel->getLaporanPembelian($start_date, $end_date);

    $totalBelanja = 0;
    $totalItemQty = 0;
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $totalBelanja += (float)$r['total'];
        $detailStmt = $pembelianModel->getDetailPembelian($r['id_pembelian']);
        $detailList = [];
        while ($d = $detailStmt->fetch(PDO::FETCH_ASSOC)) {
            $totalItemQty += (int)$d['jumlah'];
            $detailList[] = $d['nama_barang'] . ' (' . (int)$d['jumlah'] . ' @ ' . formatCurrency($d['harga_beli']) . ')';
        }
        $r['rincian_text'] = implode('; ', $detailList);
        $rows[] = $r;
    }

    $totalFaktur = count($rows);
    $avgBelanja = $totalFaktur > 0 ? ($totalBelanja / $totalFaktur) : 0;

    $reportTitle = 'Rekap Laporan Pengadaan Pasokan';
    $filePrefix = 'rekap_pengadaan';

    $summaryPairs = [
        ['Total Faktur Masuk', $totalFaktur . ' Faktur', 'Total Belanja', formatCurrency($totalBelanja)],
        ['Total Unit Masuk', $totalItemQty . ' Item', 'Rata-rata / Faktur', formatCurrency($avgBelanja)],
        ['Periode Laporan', formatTanggal($start_date) . ' - ' . formatTanggal($end_date), 'Dicetak Oleh', $userName . ' (' . ucfirst($role) . ')'],
    ];
}

$periodeLabel = ($start_date === $end_date)
    ? formatTanggal($start_date)
    : formatTanggal($start_date) . ' s/d ' . formatTanggal($end_date);

$excelQuery = http_build_query(array_filter([
    'type' => $type,
    'format' => 'excel',
    'date' => ($type === 'penjualan' && $role === 'kasir') ? $start_date : null,
    'start_date' => !($type === 'penjualan' && $role === 'kasir') ? $start_date : null,
    'end_date' => !($type === 'penjualan' && $role === 'kasir') ? $end_date : null,
]));

$backUrl = ($type === 'pembelian') ? 'laporan_pembelian.php' : 'laporan_penjualan.php';

// Output Excel (.xls)
if ($format === 'excel') {
    $filename = $filePrefix . '_' . $start_date . '_sd_' . $end_date . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; color: #0f172a; }
            table { border-collapse: collapse; width: 100%; }
            .banner { background-color: #1c385a; color: #ffffff; font-size: 15pt; font-weight: bold; padding: 12px; }
            .title { font-size: 14pt; font-weight: bold; color: #1c385a; padding-top: 10px; }
            .sub { font-size: 10pt; color: #475569; padding-bottom: 10px; }
            .sum-label { background-color: #ffffff; border: 1px solid #cbd5e1; font-weight: bold; color: #1c385a; text-align: center; padding: 6px 10px; }
            .sum-val { background-color: #8fa3b8; border: 1px solid #cbd5e1; font-weight: bold; color: #0f172a; text-align: center; padding: 6px 10px; }
            .th-main { background-color: #1c385a; color: #ffffff; font-weight: bold; border: 1px solid #1c385a; padding: 8px; text-align: left; }
            .td-key { background-color: #9bb0c4; color: #0f172a; font-weight: bold; border: 1px solid #cbd5e1; padding: 6px 8px; }
            .td-odd { background-color: #ffffff; border: 1px solid #cbd5e1; padding: 6px 8px; }
            .td-even { background-color: #e9eef3; border: 1px solid #cbd5e1; padding: 6px 8px; }
            .td-total { background-color: #1c385a; color: #ffffff; font-weight: bold; border: 1px solid #1c385a; padding: 8px; }
            .num { text-align: right; }
        </style>
    </head>
    <body>
        <table>
            <tr><td colspan="<?php echo ($type === 'penjualan') ? 5 : 5; ?>" class="banner"><?php echo htmlspecialchars(strtoupper($namaToko)); ?></td></tr>
            <tr><td colspan="5" class="title"><?php echo htmlspecialchars($reportTitle); ?></td></tr>
            <tr><td colspan="5" class="sub">Periode: <?php echo htmlspecialchars($periodeLabel); ?> | Dicetak: <?php echo date('d/m/Y H:i'); ?></td></tr>
            <tr><td colspan="5">&nbsp;</td></tr>
            <?php foreach ($summaryPairs as $pair): ?>
            <tr>
                <td class="sum-label"><?php echo htmlspecialchars($pair[0]); ?></td>
                <td class="sum-val"><?php echo htmlspecialchars($pair[1]); ?></td>
                <td></td>
                <td class="sum-label"><?php echo htmlspecialchars($pair[2]); ?></td>
                <td class="sum-val"><?php echo htmlspecialchars($pair[3]); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr><td colspan="5">&nbsp;</td></tr>
            <?php if ($type === 'penjualan'): ?>
            <tr>
                <th class="th-main">No. Faktur</th>
                <th class="th-main">Tanggal</th>
                <th class="th-main">Pelanggan</th>
                <th class="th-main">Kasir</th>
                <th class="th-main num">Total Bayar</th>
            </tr>
            <?php foreach ($rows as $idx => $r): $cls = ($idx % 2 === 0) ? 'td-odd' : 'td-even'; ?>
            <tr>
                <td class="td-key"><?php echo htmlspecialchars($r['no_faktur']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo formatTanggal($r['tgl_penjualan']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo htmlspecialchars($r['nama_customer']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo htmlspecialchars($r['kasir']); ?></td>
                <td class="<?php echo $cls; ?> num"><?php echo formatCurrency($r['total_bayar']); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="4" class="td-total">TOTAL OMZET PERIODE</td>
                <td class="td-total num"><?php echo formatCurrency($totalOmzet); ?></td>
            </tr>
            <?php else: ?>
            <tr>
                <th class="th-main">No. Faktur</th>
                <th class="th-main">Tanggal</th>
                <th class="th-main">Vendor Pemasok</th>
                <th class="th-main">Rincian Item</th>
                <th class="th-main num">Total Tagihan</th>
            </tr>
            <?php foreach ($rows as $idx => $r): $cls = ($idx % 2 === 0) ? 'td-odd' : 'td-even'; ?>
            <tr>
                <td class="td-key"><?php echo htmlspecialchars($r['no_faktur']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo formatTanggal($r['tgl_pembelian']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo htmlspecialchars($r['nama_vendor']); ?></td>
                <td class="<?php echo $cls; ?>"><?php echo htmlspecialchars($r['rincian_text']); ?></td>
                <td class="<?php echo $cls; ?> num"><?php echo formatCurrency($r['total']); ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="4" class="td-total">TOTAL BELANJA PASOKAN</td>
                <td class="td-total num"><?php echo formatCurrency($totalBelanja); ?></td>
            </tr>
            <?php endif; ?>
        </table>
    </body>
    </html>
    <?php
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($reportTitle); ?> - <?php echo htmlspecialchars($namaToko); ?></title>
    <link rel="stylesheet" href="assets/css/dynamic.php">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
            background: #e2e8f0;
            color: #1e293b;
            padding: 24px 16px 48px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .toolbar {
            max-width: 960px;
            margin: 0 auto 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .toolbar-group {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .t-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.16s ease;
        }
        .t-btn-pdf {
            background: linear-gradient(135deg, var(--color-primary, #0284c7), var(--color-primary-dark, #0369a1));
            color: #ffffff;
            box-shadow: 0 6px 14px -4px rgba(15, 23, 42, 0.35);
        }
        .t-btn-pdf:hover { filter: brightness(0.95); }
        .t-btn-excel {
            background: var(--color-success, #10b981);
            color: #ffffff;
            box-shadow: 0 6px 14px -4px rgba(16, 185, 129, 0.35);
        }
        .t-btn-excel:hover { filter: brightness(0.95); }
        .t-btn-back {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .t-btn-back:hover { background: #f8fafc; }

        /* Executive Report Sheet (Matches Reference Layout) */
        .sheet {
            max-width: 960px;
            margin: 0 auto;
            background: #ffffff;
            box-shadow: 0 20px 44px -18px rgba(15, 23, 42, 0.28);
            overflow: hidden;
        }
        .sheet-banner {
            background: linear-gradient(90deg, #162f4d 0%, #1f4068 65%, #162f4d 100%);
            color: #ffffff;
            padding: 20px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .sheet-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }
        .sheet-banner-meta {
            text-align: right;
            font-size: 11.5px;
            color: rgba(255, 255, 255, 0.78);
            line-height: 1.45;
        }
        .sheet-body {
            padding: 28px 36px 36px;
        }
        .sheet-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 28px;
            margin-bottom: 26px;
            flex-wrap: wrap;
        }
        .sheet-heading {
            flex: 1;
            min-width: 240px;
        }
        .sheet-heading h1 {
            font-size: 22px;
            font-weight: 800;
            color: #1c385a;
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }
        .sheet-heading p {
            font-size: 12px;
            color: #475569;
            line-height: 1.6;
        }

        /* Executive Summary Matrix Table */
        .summary-matrix {
            border-collapse: collapse;
            min-width: 440px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }
        .summary-matrix td {
            border: 1px solid #cbd5e1;
            padding: 9px 14px;
            font-size: 12px;
            text-align: center;
            vertical-align: middle;
        }
        .summary-matrix td.sm-label {
            background: #ffffff;
            color: #1c385a;
            font-weight: 700;
            width: 135px;
        }
        .summary-matrix td.sm-val {
            background: #92a4b8;
            color: #0f172a;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            min-width: 105px;
        }

        /* Main Data Table */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        .report-table thead th {
            background: #1c385a;
            color: #ffffff;
            font-weight: 700;
            padding: 11px 12px;
            text-align: left;
            border: 1px solid #1c385a;
            letter-spacing: 0.01em;
        }
        .report-table thead th.num,
        .report-table tbody td.num,
        .report-table tfoot td.num {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }
        .report-table tbody td {
            padding: 9px 12px;
            border: 1px solid #d5dde5;
            color: #334155;
            vertical-align: top;
        }
        .report-table tbody tr:nth-child(odd) td {
            background: #ffffff;
        }
        .report-table tbody tr:nth-child(even) td {
            background: #eef2f6;
        }
        .report-table tbody td.col-key {
            background: #95a7bc !important;
            color: #0f172a;
            font-weight: 700;
            white-space: nowrap;
        }
        .report-table tfoot td {
            background: #1c385a;
            color: #ffffff;
            font-weight: 700;
            padding: 10px 12px;
            border: 1px solid #1c385a;
        }
        .sheet-footer {
            margin-top: 22px;
            padding-top: 12px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #64748b;
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .toolbar { display: none !important; }
            .sheet {
                box-shadow: none;
                max-width: 100%;
            }
            .sheet-banner { padding: 16px 24px; }
            .sheet-body { padding: 20px 24px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?php echo $backUrl; ?>" class="t-btn t-btn-back">&larr; Kembali ke Laporan</a>
        <div class="toolbar-group">
            <a href="cetak_rekap.php?<?php echo htmlspecialchars($excelQuery); ?>" class="t-btn t-btn-excel">
                <svg style="width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="12" x2="12" y1="18" y2="12"></line><polyline points="9 15 12 18 15 15"></polyline></svg>
                Download Excel (.xls)
            </a>
            <button type="button" onclick="window.print()" class="t-btn t-btn-pdf">
                <svg style="width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;" viewBox="0 0 24 24"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect width="12" height="8" x="6" y="14"></rect></svg>
                Simpan PDF / Cetak
            </button>
        </div>
    </div>

    <div class="sheet">
        <div class="sheet-banner">
            <div class="sheet-brand">
                <svg style="width:24px;height:24px;stroke:currentColor;stroke-width:2;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24">
                    <circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle>
                    <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                </svg>
                <span><?php echo htmlspecialchars($namaToko); ?></span>
            </div>
            <div class="sheet-banner-meta">
                <div><strong>LAPORAN REKAPITULASI</strong></div>
                <div>Dicetak: <?php echo date('d M Y, H:i'); ?> WIB</div>
            </div>
        </div>

        <div class="sheet-body">
            <div class="sheet-top">
                <div class="sheet-heading">
                    <h1><?php echo htmlspecialchars($reportTitle); ?></h1>
                    <p>
                        <strong>Periode:</strong> <?php echo htmlspecialchars($periodeLabel); ?><br>
                        <strong>Petugas:</strong> <?php echo htmlspecialchars($userName); ?> (<?php echo ucfirst($role); ?>)
                    </p>
                </div>

                <table class="summary-matrix">
                    <?php foreach ($summaryPairs as $pair): ?>
                    <tr>
                        <td class="sm-label"><?php echo htmlspecialchars($pair[0]); ?></td>
                        <td class="sm-val"><?php echo htmlspecialchars($pair[1]); ?></td>
                        <td class="sm-label"><?php echo htmlspecialchars($pair[2]); ?></td>
                        <td class="sm-val"><?php echo htmlspecialchars($pair[3]); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>

            <table class="report-table">
                <?php if ($type === 'penjualan'): ?>
                <thead>
                    <tr>
                        <th style="width: 175px;">No. Faktur</th>
                        <th style="width: 135px;">Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Kasir</th>
                        <th class="num" style="width: 150px;">Total Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 24px; color: #64748b;">
                            Tidak ada data transaksi pada periode ini.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-key"><?php echo htmlspecialchars($r['no_faktur']); ?></td>
                        <td><?php echo formatTanggal($r['tgl_penjualan']); ?></td>
                        <td><?php echo htmlspecialchars($r['nama_customer']); ?></td>
                        <td><?php echo htmlspecialchars($r['kasir']); ?></td>
                        <td class="num"><strong><?php echo formatCurrency($r['total_bayar']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL OMZET PERIODE (<?php echo $totalTransaksi; ?> TRANSAKSI)</td>
                        <td class="num"><?php echo formatCurrency($totalOmzet); ?></td>
                    </tr>
                </tfoot>
                <?php else: ?>
                <thead>
                    <tr>
                        <th style="width: 170px;">No. Faktur</th>
                        <th style="width: 125px;">Tanggal</th>
                        <th style="width: 170px;">Vendor Pemasok</th>
                        <th>Rincian Item</th>
                        <th class="num" style="width: 145px;">Total Tagihan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 24px; color: #64748b;">
                            Tidak ada data pengadaan pada periode ini.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-key"><?php echo htmlspecialchars($r['no_faktur']); ?></td>
                        <td><?php echo formatTanggal($r['tgl_pembelian']); ?></td>
                        <td><?php echo htmlspecialchars($r['nama_vendor']); ?></td>
                        <td><?php echo htmlspecialchars($r['rincian_text']); ?></td>
                        <td class="num"><strong><?php echo formatCurrency($r['total']); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL BELANJA PASOKAN (<?php echo $totalFaktur; ?> FAKTUR)</td>
                        <td class="num"><?php echo formatCurrency($totalBelanja); ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>

            <div class="sheet-footer">
                <span><?php echo htmlspecialchars($namaToko); ?> &mdash; Sistem Manajemen Pet Shop &amp; Pet Hotel</span>
                <span>Dokumen ini dihasilkan otomatis oleh sistem</span>
            </div>
        </div>
    </div>
</body>
</html>
