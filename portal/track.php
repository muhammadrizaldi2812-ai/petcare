<?php
require_once dirname(__DIR__) . '/config/config.php';
requireCustomerLogin();

require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();
$inapModel = new Inap($db);
$pengaturanModel = new Pengaturan($db);

$customer_id = $_SESSION['customer_id'];
$hourly_penalty_rate = (float)($pengaturanModel->get('tarif_denda_overstay_per_jam') ?? 15000);

$all_stays = $inapModel->getCustomerBookings($customer_id);
$active_stays = [];
$completed_stays = [];
$care_logs_map = [];
$total_logs_count = 0;
$count_checkin = 0;
$count_waiting = 0;

foreach ($all_stays as $stay) {
    $logs = $inapModel->getCareLogs((int)$stay['id_inap']);
    $care_logs_map[(int)$stay['id_inap']] = $logs;

    if (in_array($stay['status_inap'], ['Booking', 'Check-In', 'Menunggu_Pembayaran'], true)) {
        $active_stays[] = $stay;
        $total_logs_count += count($logs);
        if ($stay['status_inap'] === 'Check-In') {
            $count_checkin++;
        } else {
            $count_waiting++;
        }
    } elseif ($stay['status_inap'] === 'Selesai') {
        $completed_stays[] = $stay;
    }
}

$stepOrder = [
    'Booking' => 1,
    'Check-In' => 2,
    'Menunggu_Pembayaran' => 3,
    'Selesai' => 4,
];

$statusBadgeMap = [
    'Booking' => ['label' => 'Menunggu Check-In', 'bg' => 'var(--portal-primary-soft)', 'color' => 'var(--portal-primary-dark)'],
    'Check-In' => ['label' => 'Sedang Menginap (Live)', 'bg' => '#ecfdf5', 'color' => '#047857'],
    'Menunggu_Pembayaran' => ['label' => 'Menunggu Pelunasan', 'bg' => '#fffbeb', 'color' => '#b45309'],
];

$kategoriBadgeMap = [
    'Makan' => ['bg' => '#fef3c7', 'color' => '#b45309'],
    'Aktivitas' => ['bg' => 'var(--portal-primary-soft)', 'color' => 'var(--portal-primary-dark)'],
    'Kesehatan' => ['bg' => '#ecfdf5', 'color' => '#047857'],
    'Kebersihan' => ['bg' => '#ede9fe', 'color' => '#6d28d9'],
    'Catatan' => ['bg' => '#f1f5f9', 'color' => '#334155'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Tracking Penitipan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
    <style>
        .trk-kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .trk-kpi {
            background: #ffffff;
            border: 1px solid var(--portal-border);
            border-radius: 16px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }
        .trk-kpi-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--portal-muted);
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            gap: 7px;
        }
        .trk-kpi-val {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--portal-ink);
            letter-spacing: -0.025em;
        }
        .trk-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2);
            display: inline-block;
            flex-shrink: 0;
        }
        .trk-card {
            padding: 24px;
            margin-bottom: 22px;
        }
        .trk-card-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 14px;
            flex-wrap: wrap;
            padding-bottom: 18px;
            border-bottom: 1px solid #f1f5f9;
        }
        .trk-pet-info {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }
        .trk-avatar {
            width: 56px;
            height: 56px;
            min-width: 56px;
            border-radius: 14px;
            object-fit: cover;
            border: 2px solid #e2e8f0;
            flex-shrink: 0;
        }
        .trk-stepper {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin: 18px 0 20px;
        }
        .trk-step {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .trk-step-bar {
            height: 6px;
            border-radius: 999px;
            background: #e2e8f0;
        }
        .trk-step.done .trk-step-bar { background: var(--portal-primary); }
        .trk-step.current .trk-step-bar { background: #10b981; }
        .trk-step-name {
            font-size: 0.76rem;
            font-weight: 600;
            color: #94a3b8;
        }
        .trk-step.done .trk-step-name { color: var(--portal-primary-dark); }
        .trk-step.current .trk-step-name { color: #059669; font-weight: 700; }

        .trk-body-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
            gap: 20px;
            align-items: start;
        }
        .trk-box {
            background: #f8fafc;
            border: 1px solid var(--portal-border);
            border-radius: 16px;
            padding: 16px 18px;
        }
        .trk-box-title {
            margin: 0 0 12px;
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--portal-ink);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .trk-detail-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            padding: 6px 0;
            font-size: 0.84rem;
            border-bottom: 1px dashed #e2e8f0;
        }
        .trk-detail-row:last-child { border-bottom: none; }
        .trk-detail-row span { color: var(--portal-muted); }
        .trk-detail-row strong { color: var(--portal-ink); text-align: right; }

        .trk-timer-banner {
            margin-top: 12px;
            padding: 10px 14px;
            border-radius: 12px;
            background: var(--portal-primary-soft);
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.25));
            color: var(--portal-primary-dark);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 0.84rem;
            font-weight: 600;
            flex-wrap: wrap;
        }
        .trk-timer-banner.overstay {
            background: #fef2f2;
            border-color: #fecaca;
            color: #b91c1c;
        }

        /* Daily Care Log Timeline */
        .trk-timeline {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .trk-log-item {
            background: #ffffff;
            border: 1px solid var(--portal-border);
            border-radius: 12px;
            padding: 12px 14px;
        }
        .trk-log-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 6px;
        }
        .trk-log-cat {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 9px;
            border-radius: 999px;
        }
        .trk-log-time {
            font-size: 0.74rem;
            color: #64748b;
        }
        .trk-log-cond {
            font-size: 0.82rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 3px;
        }
        .trk-log-note {
            font-size: 0.84rem;
            color: #334155;
            line-height: 1.5;
        }
        .trk-log-staff {
            margin-top: 6px;
            font-size: 0.73rem;
            color: #64748b;
        }

        @media (max-width: 860px) {
            .trk-body-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 680px) {
            .trk-kpi-grid { grid-template-columns: 1fr; gap: 10px; }
            .trk-card { padding: 18px 16px; }
            .trk-stepper { gap: 6px; }
            .trk-step-name { font-size: 0.68rem; }
        }
    </style>
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <div class="portal-menu">
            <a href="index.php" class="portal-link">Beranda</a>
            <a href="my_pets.php" class="portal-link">Anabul Saya</a>
            <a href="track.php" class="portal-link active">Live Tracking</a>
            <a href="booking.php" class="portal-link">Booking Online</a>
            <a href="pembayaran.php" class="portal-link">Pembayaran</a>
            <a href="riwayat.php" class="portal-link">Riwayat Struk</a>
            <a href="profil.php" class="portal-link">Profil</a>
            <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
        </div>
    </nav>

    <div class="portal-container">
        <div class="portal-page-header">
            <div>
                <h2 style="display: inline-flex; align-items: center; gap: 10px;">
                    <span class="trk-live-dot" aria-hidden="true"></span>
                    Live Tracking Penitipan Anabul
                </h2>
                <p>Pantau tahap kamar, estimasi biaya, hitung mundur penjemputan, dan catatan perawatan harian dari staf.</p>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <button type="button" class="portal-btn portal-btn-secondary" onclick="window.location.reload()">
                    <svg style="width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;" viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                    Perbarui Status
                </button>
                <a href="booking.php" class="portal-btn">+ Booking Hotel</a>
            </div>
        </div>

        <!-- Ringkasan Tracking -->
        <div class="trk-kpi-grid">
            <div class="trk-kpi">
                <div class="trk-kpi-label"><span class="trk-live-dot"></span> Sedang Menginap</div>
                <div class="trk-kpi-val"><?php echo $count_checkin; ?> Anabul</div>
            </div>
            <div class="trk-kpi">
                <div class="trk-kpi-label">Menunggu Check-In / Pelunasan</div>
                <div class="trk-kpi-val"><?php echo $count_waiting; ?> Reservasi</div>
            </div>
            <div class="trk-kpi">
                <div class="trk-kpi-label">Catatan Perawatan Aktif</div>
                <div class="trk-kpi-val"><?php echo $total_logs_count; ?> Update</div>
            </div>
        </div>

        <!-- Daftar Penitipan Aktif -->
        <?php if (empty($active_stays)): ?>
        <div class="portal-card" style="text-align: center; padding: 40px 24px;">
            <div style="width: 52px; height: 52px; border-radius: 16px; background: var(--portal-primary-soft); color: var(--portal-primary); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                <svg style="width: 24px; height: 24px; stroke: currentColor; stroke-width: 1.9; fill: none;" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path></svg>
            </div>
            <h3 style="margin: 0 0 8px; font-weight: 800; color: var(--portal-ink);">Belum Ada Penitipan Aktif</h3>
            <p style="margin: 0 auto 20px; max-width: 440px; color: var(--portal-muted); font-size: 0.92rem;">
                Saat anabul Anda sedang dalam proses booking atau menginap di Pet Hotel, seluruh progres kamar dan laporan perawatan harian akan tampil secara real-time di halaman ini.
            </p>
            <a href="booking.php" class="portal-btn">Buat Reservasi Pet Hotel</a>
        </div>
        <?php else: ?>
            <?php foreach ($active_stays as $stay):
                $idInap = (int)$stay['id_inap'];
                $curStep = $stepOrder[$stay['status_inap']] ?? 1;
                $badge = $statusBadgeMap[$stay['status_inap']] ?? ['label' => $stay['status_inap'], 'bg' => '#f1f5f9', 'color' => '#475569'];
                $spesies = $stay['spesies'] ?? 'Kucing';
                $logs = $care_logs_map[$idInap] ?? [];

                $masukTs = strtotime($stay['tgl_masuk']);
                $estOutTs = strtotime($stay['tgl_estimasi_keluar']);
                $diffDays = max(1, (int)ceil(max(3600, $estOutTs - $masukTs) / 86400));
                $tarifMalam = (float)($stay['tarif_per_malam'] ?? 0);
                $biayaKamar = $diffDays * $tarifMalam;
                $biayaPakan = ($stay['opsi_pakan'] === 'Disediakan_Toko') ? ($diffDays * 20000) : 0;
                $dp = (float)($stay['uang_muka_dp'] ?? 0);
                $estTotal = ($stay['total_biaya_akhir'] > 0) ? (float)$stay['total_biaya_akhir'] : ($biayaKamar + $biayaPakan);
                $estSisa = max(0, $estTotal - $dp);
            ?>
            <div class="portal-card trk-card">
                <div class="trk-card-head">
                    <div class="trk-pet-info">
                        <img src="<?php echo htmlspecialchars(Hewan::getPhotoUrl($stay, '../')); ?>" alt="<?php echo htmlspecialchars($stay['nama_hewan']); ?>" class="trk-avatar">
                        <div style="min-width: 0;">
                            <h3 style="margin: 0 0 3px; font-size: 1.2rem; font-weight: 800; color: var(--portal-ink);">
                                <?php echo htmlspecialchars($stay['nama_hewan']); ?>
                            </h3>
                            <div style="font-size: 0.84rem; color: var(--portal-muted);">
                                <?php echo htmlspecialchars($spesies); ?> • <?php echo htmlspecialchars($stay['ras'] ?? 'Mix Breed'); ?>
                                &nbsp;|&nbsp;
                                <strong>Kamar <?php echo htmlspecialchars($stay['nomor_kandang']); ?></strong> (<?php echo htmlspecialchars($stay['ukuran']); ?>)
                            </div>
                        </div>
                    </div>
                    <span style="background: <?php echo $badge['bg']; ?>; color: <?php echo $badge['color']; ?>; padding: 6px 13px; border-radius: 999px; font-size: 0.78rem; font-weight: 700; white-space: nowrap;">
                        <?php echo htmlspecialchars($badge['label']); ?>
                    </span>
                </div>

                <!-- 4-Step Visual Progress -->
                <div class="trk-stepper" aria-label="Tahap penitipan">
                    <?php
                    $stepLabels = [1 => '1. Booking', 2 => '2. Check-In & Dirawat', 3 => '3. Pelunasan', 4 => '4. Selesai'];
                    foreach ($stepLabels as $idx => $lbl):
                        $cls = ($idx < $curStep) ? 'done' : (($idx === $curStep) ? 'current' : '');
                    ?>
                    <div class="trk-step <?php echo $cls; ?>">
                        <div class="trk-step-bar"></div>
                        <span class="trk-step-name"><?php echo $lbl; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="trk-body-grid">
                    <!-- Kiri: Jadwal & Estimasi Biaya -->
                    <div class="trk-box">
                        <h4 class="trk-box-title">
                            <span>Detail Kamar &amp; Estimasi Biaya</span>
                            <span style="font-size: 0.75rem; color: var(--portal-primary); font-weight: 700;">#INAP-<?php echo $idInap; ?></span>
                        </h4>
                        <div class="trk-detail-row">
                            <span>Waktu Masuk</span>
                            <strong><?php echo formatTanggalWaktu($stay['tgl_masuk']); ?></strong>
                        </div>
                        <div class="trk-detail-row">
                            <span>Estimasi Keluar</span>
                            <strong><?php echo formatTanggalWaktu($stay['tgl_estimasi_keluar']); ?></strong>
                        </div>
                        <div class="trk-detail-row">
                            <span>Durasi &amp; Tarif Kamar</span>
                            <strong><?php echo $diffDays; ?> malam &times; <?php echo formatCurrency($tarifMalam); ?></strong>
                        </div>
                        <div class="trk-detail-row">
                            <span>Opsi Pakan</span>
                            <strong><?php echo str_replace('_', ' ', $stay['opsi_pakan']); ?><?php echo $biayaPakan > 0 ? ' (' . formatCurrency($biayaPakan) . ')' : ''; ?></strong>
                        </div>
                        <div class="trk-detail-row">
                            <span>Uang Muka (DP)</span>
                            <strong><?php echo formatCurrency($dp); ?></strong>
                        </div>
                        <div class="trk-detail-row">
                            <span>Estimasi Sisa Tagihan</span>
                            <strong style="color: var(--portal-primary); font-size: 0.95rem;"><?php echo formatCurrency($estSisa); ?></strong>
                        </div>

                        <?php if ($stay['status_inap'] === 'Check-In' && $estOutTs): ?>
                        <div class="trk-timer-banner" data-live-checkout="<?php echo date('c', $estOutTs); ?>" data-penalty-rate="<?php echo $hourly_penalty_rate; ?>">
                            <span>Status Waktu Inap</span>
                            <strong class="trk-timer-text">Menghitung...</strong>
                        </div>
                        <?php elseif ($stay['status_inap'] === 'Menunggu_Pembayaran'): ?>
                        <div class="trk-timer-banner" style="background: #fffbeb; border-color: #fde68a; color: #b45309;">
                            <span>Siap Dijemput</span>
                            <strong>Silakan selesaikan pelunasan di kasir</strong>
                        </div>
                        <?php else: ?>
                        <div class="trk-timer-banner">
                            <span>Menunggu Kedatangan</span>
                            <strong>Kamar telah disiapkan sesuai jadwal</strong>
                        </div>
                        <?php endif; ?>
                        <?php if ($estSisa > 0): ?>
                        <div style="margin-top: 12px;">
                            <a href="pembayaran.php?id_inap=<?php echo $idInap; ?>" class="portal-btn" style="width: 100%; padding: 9px 14px; font-size: 0.84rem;">
                                Bayar Online (Sisa <?php echo formatCurrency($estSisa); ?>)
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Kanan: Timeline Log Perawatan Harian -->
                    <div class="trk-box">
                        <h4 class="trk-box-title">
                            <span>Log Perawatan Harian</span>
                            <span style="font-size: 0.74rem; color: var(--portal-muted); font-weight: 600;"><?php echo count($logs); ?> catatan</span>
                        </h4>
                        <ul class="trk-timeline">
                            <?php foreach ($logs as $log):
                                $cStyle = $kategoriBadgeMap[$log['kategori']] ?? ['bg' => '#f1f5f9', 'color' => '#334155'];
                            ?>
                            <li class="trk-log-item">
                                <div class="trk-log-top">
                                    <span class="trk-log-cat" style="background: <?php echo $cStyle['bg']; ?>; color: <?php echo $cStyle['color']; ?>;">
                                        <?php echo htmlspecialchars($log['kategori']); ?>
                                    </span>
                                    <span class="trk-log-time"><?php echo formatTanggalWaktu($log['created_at']); ?></span>
                                </div>
                                <div class="trk-log-cond"><?php echo htmlspecialchars($log['kondisi']); ?></div>
                                <div class="trk-log-note"><?php echo nl2br(htmlspecialchars($log['catatan'])); ?></div>
                                <?php if (!empty($log['nama_staf'])): ?>
                                <div class="trk-log-staff">Dicatat oleh: <?php echo htmlspecialchars($log['nama_staf']); ?></div>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>

                            <!-- Milestone otomatis dari sistem -->
                            <li class="trk-log-item" style="background: #f8fafc; border-style: dashed;">
                                <div class="trk-log-top">
                                    <span class="trk-log-cat" style="background: var(--portal-primary-soft); color: var(--portal-primary-dark);">Sistem</span>
                                    <span class="trk-log-time"><?php echo formatTanggalWaktu($stay['tgl_masuk']); ?></span>
                                </div>
                                <div class="trk-log-cond">
                                    <?php echo ($stay['status_inap'] === 'Booking') ? 'Reservasi Kamar Terdaftar' : 'Anabul Check-In ke Kamar ' . htmlspecialchars($stay['nomor_kandang']); ?>
                                </div>
                                <div class="trk-log-note">
                                    <?php echo empty($logs) ? 'Belum ada catatan perawatan tambahan dari staf. Update kondisi makan, bermain, dan kebersihan akan tampil otomatis di sini.' : 'Pencatatan awal penitipan di sistem PetCare.'; ?>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Riwayat Penitipan Selesai -->
        <?php if (!empty($completed_stays)): ?>
        <div class="portal-card" style="margin-top: 28px;">
            <h3 style="margin: 0 0 14px; font-weight: 800; color: var(--portal-ink); font-size: 1.05rem;">Riwayat Penitipan Selesai</h3>
            <div class="portal-table-wrap">
                <table class="portal-table">
                    <thead>
                        <tr>
                            <th>Anabul</th>
                            <th>Kamar</th>
                            <th>Periode Inap</th>
                            <th>Total Biaya</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($completed_stays, 0, 6) as $done): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($done['nama_hewan']); ?></strong></td>
                            <td><?php echo htmlspecialchars($done['nomor_kandang']); ?> (<?php echo htmlspecialchars($done['ukuran']); ?>)</td>
                            <td><?php echo formatTanggalWaktu($done['tgl_masuk']); ?> &mdash; <?php echo formatTanggalWaktu($done['tgl_estimasi_keluar']); ?></td>
                            <td><strong><?php echo formatCurrency($done['total_biaya_akhir'] ?? 0); ?></strong></td>
                            <td><span class="portal-badge portal-badge-success">Selesai</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function updateLiveTrackers() {
            document.querySelectorAll('[data-live-checkout]').forEach(function (el) {
                const target = new Date(el.getAttribute('data-live-checkout')).getTime();
                const penaltyRate = parseFloat(el.getAttribute('data-penalty-rate')) || 15000;
                const out = el.querySelector('.trk-timer-text');
                if (!target || !out) return;

                const diffMs = target - Date.now();
                const absMins = Math.floor(Math.abs(diffMs) / 60000);
                const days = Math.floor(absMins / 1440);
                const hours = Math.floor((absMins % 1440) / 60);
                const mins = absMins % 60;
                const parts = [];
                if (days > 0) parts.push(days + ' hari');
                if (hours > 0) parts.push(hours + ' jam');
                if (days === 0 && mins > 0) parts.push(mins + ' mnt');
                const label = parts.length ? parts.join(' ') : 'kurang dari 1 mnt';

                if (diffMs >= 0) {
                    el.classList.remove('overstay');
                    out.textContent = 'Sisa waktu inap: ' + label;
                } else {
                    const overstayHours = Math.ceil(Math.abs(diffMs) / 3600000);
                    const estDenda = overstayHours * penaltyRate;
                    el.classList.add('overstay');
                    out.textContent = 'Overstay +' + label + ' (Est. Denda +Rp ' + estDenda.toLocaleString('id-ID') + ')';
                }
            });
        }
        updateLiveTrackers();
        setInterval(updateLiveTrackers, 30000);
    </script>
</body>
</html>
