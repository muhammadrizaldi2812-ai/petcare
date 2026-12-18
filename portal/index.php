<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Inap.php';

// Handle Portal Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['customer_id'], $_SESSION['customer_nama'], $_SESSION['customer_telepon']);
    header('Location: ../login.php');
    exit();
}

// Alihkan tautan reset password lama ke halaman login terpadu
if (!empty($_GET['reset'])) {
    header('Location: ../login.php?reset=' . urlencode($_GET['reset']));
    exit();
}

// Wajib login melalui halaman login terpadu (otomatis mendeteksi staf / pelanggan)
if (!isCustomerLoggedIn()) {
    $query = (($_GET['tab'] ?? '') === 'register') ? '?tab=register' : '';
    header('Location: ../login.php' . $query);
    exit();
}

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);
$inapModel = new Inap($db);

$customer_id = $_SESSION['customer_id'];
Hewan::ensureSchema($db);
$my_pets = $customerModel->getPets($customer_id);
$active_stays = $inapModel->getCustomerBookings($customer_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Mandiri Pelanggan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.2">
    <style>
        .track-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        .track-title-wrap {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .track-live-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #10b981;
            box-shadow: 0 0 0 4px rgba(16, 185, 129, 0.2);
            display: inline-block;
            flex-shrink: 0;
        }
        .track-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }
        .track-card {
            margin-bottom: 0;
            padding: 20px 22px;
            border: 1px solid #cbd5e1;
        }
        .track-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 6px;
            margin: 16px 0 14px;
        }
        .track-step {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .track-bar {
            height: 5px;
            border-radius: 999px;
            background: #e2e8f0;
        }
        .track-step.done .track-bar {
            background: var(--portal-primary);
        }
        .track-step.current .track-bar {
            background: #10b981;
        }
        .track-step-label {
            font-size: 0.7rem;
            font-weight: 600;
            color: #94a3b8;
            line-height: 1.2;
        }
        .track-step.done .track-step-label {
            color: var(--portal-primary-dark);
        }
        .track-step.current .track-step-label {
            color: #059669;
            font-weight: 700;
        }
        .track-meta {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 8px 12px;
            padding: 12px;
            border-radius: 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            font-size: 0.8rem;
            color: #334155;
        }
        .track-meta-label {
            display: block;
            font-size: 0.7rem;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 2px;
        }
        .track-countdown {
            margin-top: 12px;
            padding: 8px 12px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            background: var(--portal-primary-soft);
            color: var(--portal-primary-dark);
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.25));
        }
        .track-countdown.overstay {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }
        @media (max-width: 520px) {
            .track-meta {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="portal-body">
    <!-- Navbar Portal -->
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <?php require __DIR__ . '/_nav.php'; ?>
    </nav>

    <div class="portal-container">
        <?php require __DIR__ . '/_subnav.php'; ?>
        <!-- Dashboard Pelanggan Setelah Login -->
            <div class="portal-card portal-hero-banner">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 18px;">
                    <div>
                        <h2 style="margin: 0 0 6px 0; color: #ffffff; font-weight: 800; letter-spacing: -0.025em;">
                            Halo, <?php echo htmlspecialchars($_SESSION['customer_nama']); ?>!
                        </h2>
                        <p style="margin: 0; color: rgba(255, 255, 255, 0.85); font-size: 0.95rem;">
                            Pantau kondisi dan jadwal anabul Anda secara real-time.
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="booking.php" class="portal-btn portal-btn-white">+ Booking Hotel</a>
                        <a href="my_pets.php" class="portal-btn portal-btn-outline-light">Kelola Anabul</a>
                    </div>
                </div>
            </div>

            <!-- Live Tracking Penitipan Aktif -->
            <?php
            $live_stays = array_values(array_filter($active_stays, function ($s) {
                return in_array($s['status_inap'], ['Booking', 'Check-In', 'Menunggu_Pembayaran'], true);
            }));
            $stepOrder = [
                'Booking' => 1,
                'Check-In' => 2,
                'Menunggu_Pembayaran' => 3,
                'Selesai' => 4,
            ];
            $statusBadgeMap = [
                'Booking' => ['label' => 'Menunggu Check-In', 'bg' => 'var(--portal-primary-soft)', 'color' => 'var(--portal-primary-dark)'],
                'Check-In' => ['label' => 'Sedang Menginap', 'bg' => '#ecfdf5', 'color' => '#047857'],
                'Menunggu_Pembayaran' => ['label' => 'Menunggu Pelunasan', 'bg' => '#fffbeb', 'color' => '#b45309'],
            ];
            ?>
            <div class="track-header">
                <div class="track-title-wrap">
                    <span class="track-live-dot" aria-hidden="true"></span>
                    <h3 style="margin: 0; color: #0f172a;">Live Tracking (<?php echo count($live_stays); ?> Aktif)</h3>
                </div>
                <a href="track.php" style="color: var(--portal-primary); font-weight: 600; font-size: 0.9rem; text-decoration: none; white-space: nowrap;">Selengkapnya &rarr;</a>
            </div>

            <?php if (!empty($live_stays)): ?>
            <div class="track-grid">
                <?php foreach ($live_stays as $stay):
                    $curStep = $stepOrder[$stay['status_inap']] ?? 1;
                    $badge = $statusBadgeMap[$stay['status_inap']] ?? ['label' => $stay['status_inap'], 'bg' => '#f1f5f9', 'color' => '#475569'];
                    $spesiesStay = $stay['spesies'] ?? 'Kucing';
                    $estOutTs = strtotime($stay['tgl_estimasi_keluar']);
                ?>
                <div class="portal-card track-card">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                            <img src="<?php echo htmlspecialchars(Hewan::getPhotoUrl($stay, '../')); ?>" alt="<?php echo htmlspecialchars($stay['nama_hewan']); ?>" style="width: 46px; height: 46px; min-width: 46px; border-radius: 12px; object-fit: cover; flex-shrink: 0; border: 2px solid #e2e8f0;">
                            <div style="min-width: 0;">
                                <h4 style="margin: 0 0 2px; font-size: 1.05rem; font-weight: 800; color: #0f172a; line-height: 1.25;">
                                    <?php echo htmlspecialchars($stay['nama_hewan']); ?>
                                </h4>
                                <small style="color: #64748b; display: block;">
                                    Kamar <?php echo htmlspecialchars($stay['nomor_kandang']); ?> • <?php echo htmlspecialchars($stay['ukuran']); ?>
                                </small>
                            </div>
                        </div>
                        <span style="background: <?php echo $badge['bg']; ?>; color: <?php echo $badge['color']; ?>; padding: 4px 10px; border-radius: 999px; font-size: 0.73rem; font-weight: 700; white-space: nowrap; flex-shrink: 0;">
                            <?php echo htmlspecialchars($badge['label']); ?>
                        </span>
                    </div>

                    <div class="track-steps" aria-label="Tahap penitipan">
                        <?php
                        $labels = [1 => 'Booking', 2 => 'Check-In', 3 => 'Pelunasan', 4 => 'Selesai'];
                        foreach ($labels as $idx => $lbl):
                            $cls = ($idx < $curStep) ? 'done' : (($idx === $curStep) ? 'current' : '');
                        ?>
                        <div class="track-step <?php echo $cls; ?>">
                            <div class="track-bar"></div>
                            <span class="track-step-label"><?php echo $lbl; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="track-meta">
                        <div>
                            <span class="track-meta-label">Waktu Masuk</span>
                            <strong><?php echo formatTanggalWaktu($stay['tgl_masuk']); ?></strong>
                        </div>
                        <div>
                            <span class="track-meta-label">Estimasi Keluar</span>
                            <strong><?php echo formatTanggalWaktu($stay['tgl_estimasi_keluar']); ?></strong>
                        </div>
                        <div>
                            <span class="track-meta-label">Opsi Pakan</span>
                            <strong><?php echo str_replace('_', ' ', $stay['opsi_pakan']); ?></strong>
                        </div>
                        <div>
                            <span class="track-meta-label">Uang Muka (DP)</span>
                            <strong><?php echo formatCurrency($stay['uang_muka_dp'] ?? 0); ?></strong>
                        </div>
                    </div>

                    <?php if ($stay['status_inap'] === 'Check-In' && $estOutTs): ?>
                    <div class="track-countdown" data-live-checkout="<?php echo date('c', $estOutTs); ?>">
                        <span>Status Waktu Inap</span>
                        <strong class="track-countdown-text">Menghitung...</strong>
                    </div>
                    <?php elseif ($stay['status_inap'] === 'Menunggu_Pembayaran'): ?>
                    <div class="track-countdown" style="background: #fffbeb; color: #b45309; border-color: #fde68a;">
                        <span>Siap Dijemput</span>
                        <strong>Lakukan pelunasan di kasir</strong>
                    </div>
                    <?php else: ?>
                    <div class="track-countdown">
                        <span>Menunggu Kedatangan</span>
                        <strong>Antar anabul sesuai jadwal</strong>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="portal-card" style="padding: 20px 24px; margin-bottom: 28px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="width: 40px; height: 40px; border-radius: 12px; background: #f0f9ff; color: var(--portal-primary); display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <svg style="width: 20px; height: 20px; stroke: currentColor; stroke-width: 1.9; fill: none;" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path></svg>
                    </span>
                    <div>
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">Belum ada penitipan aktif</div>
                        <div style="font-size: 0.84rem; color: #64748b;">Status kamar dan jadwal penjemputan akan tampil di sini saat anabul menginap.</div>
                    </div>
                </div>
                <a href="booking.php" class="portal-btn" style="padding: 9px 16px; font-size: 0.86rem;">Booking</a>
            </div>
            <?php endif; ?>

            <!-- Grid Ringkasan Anabul -->
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 15px;">
                <h3 style="margin: 0; color: #0f172a;">Anabul Saya (<?php echo count($my_pets); ?>)</h3>
                <a href="my_pets.php" style="color: var(--portal-primary); font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>Tambah</span>
                </a>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 280px), 1fr)); gap: 20px; margin-bottom: 30px;">
                <?php foreach ($my_pets as $pet): ?>
                <div class="portal-card" style="margin-bottom: 0; padding: 22px;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                            <img src="<?php echo htmlspecialchars(Hewan::getPhotoUrl($pet, '../')); ?>" alt="<?php echo htmlspecialchars($pet['nama_hewan']); ?>" style="width: 48px; height: 48px; min-width: 48px; border-radius: 12px; object-fit: cover; flex-shrink: 0; border: 2px solid #e2e8f0;">
                            <div style="min-width: 0;">
                                <h4 style="margin: 0 0 2px; font-size: 1.1rem; font-weight: 800; color: #0f172a; line-height: 1.25;">
                                    <?php echo htmlspecialchars($pet['nama_hewan']); ?>
                                </h4>
                                <small style="color: #64748b; display: block;">
                                    <?php echo htmlspecialchars($pet['spesies']); ?> • <?php echo htmlspecialchars($pet['ras'] ?? 'Mix'); ?>
                                </small>
                            </div>
                        </div>
                        <span style="background: var(--portal-primary-soft); color: var(--portal-primary-dark); padding: 3px 9px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; white-space: nowrap; flex-shrink: 0;">
                            <?php echo $pet['berat_badan'] ? $pet['berat_badan'].' kg' : 'Berat -'; ?>
                        </span>
                    </div>

                    <?php if (!empty($pet['catatan_alergi'])): ?>
                    <div style="background: #fef2f2; color: #991b1b; padding: 6px 10px; border-radius: 6px; font-size: 0.8rem; margin-top: 10px; font-weight: 600;">
                        <svg style="width:14px;height:14px;stroke:currentColor;stroke-width:2;fill:none;vertical-align:-2px;margin-right:3px;" viewBox="0 0 24 24"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"></path><path d="M12 9v4"></path><path d="M12 17h.01"></path></svg> Alergi: <?php echo htmlspecialchars($pet['catatan_alergi']); ?>
                    </div>
                    <?php endif; ?>

                    <div style="margin-top: 15px; border-top: 1px solid #f1f5f9; padding-top: 10px; display: flex; justify-content: space-between;">
                        <a href="booking.php?pet_id=<?php echo $pet['id_hewan']; ?>" style="font-size: 0.85rem; color: var(--portal-primary); font-weight: 600; text-decoration: none;">
                            <svg style="width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path></svg> Booking &rarr;
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($my_pets)): ?>
                <div style="grid-column: 1 / -1; background: white; padding: 30px; text-align: center; border-radius: 12px; border: 1px dashed #cbd5e1;">
                    <p style="color: #64748b; margin-bottom: 15px;">Belum ada data anabul.</p>
                    <a href="my_pets.php" class="portal-btn" style="display: inline-flex; align-items: center; gap: 6px;">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        <span>Tambah</span>
                    </a>
                </div>
                <?php endif; ?>
            </div>
    </div>

    <script>
        function updateLiveCountdowns() {
            document.querySelectorAll('[data-live-checkout]').forEach(function (el) {
                const target = new Date(el.getAttribute('data-live-checkout')).getTime();
                const out = el.querySelector('.track-countdown-text');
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
                    out.textContent = 'Sisa ' + label;
                } else {
                    el.classList.add('overstay');
                    out.textContent = 'Overstay +' + label;
                }
            });
        }
        updateLiveCountdowns();
        setInterval(updateLiveCountdowns, 30000);
    </script>
</body>
</html>
