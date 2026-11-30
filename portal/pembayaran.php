<?php
require_once dirname(__DIR__) . '/config/config.php';
requireCustomerLogin();

require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/PembayaranOnline.php';

$database = new Database();
$db = $database->getConnection();
$inapModel = new Inap($db);
$payModel = new PembayaranOnline($db);

$customer_id = (int)$_SESSION['customer_id'];
$selected_inap = isset($_GET['id_inap']) ? (int)$_GET['id_inap'] : 0;

$message = '';
$message_type = '';
if (!empty($_SESSION['flash_pay_msg'])) {
    $message = $_SESSION['flash_pay_msg'];
    $message_type = $_SESSION['flash_pay_type'] ?? 'success';
    unset($_SESSION['flash_pay_msg'], $_SESSION['flash_pay_type']);
}

// Ambil semua reservasi pelanggan yang belum selesai/batal dan masih punya sisa tagihan
$all_stays = $inapModel->getCustomerBookings($customer_id);
$payable_stays = [];
$paid_active_count = 0;
foreach ($all_stays as $s) {
    if (in_array($s['status_inap'], ['Booking', 'Check-In', 'Menunggu_Pembayaran'], true)) {
        $masukTs = strtotime($s['tgl_masuk']);
        $estOutTs = strtotime($s['tgl_estimasi_keluar']);
        $days = max(1, (int)ceil(max(3600, $estOutTs - $masukTs) / 86400));
        $tarif = (float)($s['tarif_per_malam'] ?? 0);
        $pakan = ($s['opsi_pakan'] === 'Disediakan_Toko') ? ($days * 20000) : 0;
        $estTotal = ((float)($s['total_biaya_akhir'] ?? 0) > 0) ? (float)$s['total_biaya_akhir'] : (($days * $tarif) + $pakan);
        $dp = (float)($s['uang_muka_dp'] ?? 0);
        $sisa = max(0, $estTotal - $dp);

        if ($sisa <= 0) {
            $paid_active_count++;
            continue;
        }

        $s['calc_days'] = $days;
        $s['calc_total'] = $estTotal;
        $s['calc_sisa'] = $sisa;
        $payable_stays[] = $s;
    }
}

// Handle Submit Pembayaran Online
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_payment') {
    $id_inap = (int)($_POST['id_inap'] ?? 0);
    $jenis_bayar = ($_POST['jenis_bayar'] ?? 'Pelunasan') === 'DP' ? 'DP' : 'Pelunasan';
    $metode = $_POST['metode'] ?? 'QRIS';
    if (!in_array($metode, ['QRIS', 'Transfer_Bank', 'E_Wallet'], true)) {
        $metode = 'QRIS';
    }
    $channel = sanitizeInput($_POST['channel'] ?? 'QRIS PetCare');
    $nominal = (float)($_POST['nominal'] ?? 0);
    $referensi = sanitizeInput($_POST['referensi'] ?? '');

    // Pastikan id_inap milik pelanggan yang login
    $validStay = null;
    foreach ($payable_stays as $ps) {
        if ((int)$ps['id_inap'] === $id_inap) {
            $validStay = $ps;
            break;
        }
    }

    if (!$validStay || $validStay['calc_sisa'] <= 0) {
        $message = 'Reservasi tidak ditemukan atau tagihan sudah lunas.';
        $message_type = 'error';
    } elseif ($nominal <= 0) {
        $message = 'Nominal pembayaran harus lebih dari Rp 0.';
        $message_type = 'error';
    } elseif ($existingPending = $payModel->hasPendingForBooking($id_inap, $jenis_bayar, $nominal)) {
        $message = "Konfirmasi pembayaran {$jenis_bayar} dengan nominal tersebut (<strong>" . htmlspecialchars($existingPending['kode_pembayaran']) . "</strong>) masih menunggu verifikasi kasir. Tidak perlu mengirim ulang.";
        $message_type = 'error';
    } else {
        $bukti_file = null;
        if (!empty($_FILES['bukti_file']['name']) && $_FILES['bukti_file']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bukti_file']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            if (!in_array($ext, $allowedExt, true)) {
                $message = 'Format bukti transfer harus JPG, PNG, WEBP, atau PDF.';
                $message_type = 'error';
            } elseif ($_FILES['bukti_file']['size'] > 3 * 1024 * 1024) {
                $message = 'Ukuran file bukti maksimal 3 MB.';
                $message_type = 'error';
            } else {
                $uploadDir = dirname(__DIR__) . '/uploads/pembayaran';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $safeName = 'bukti_' . $customer_id . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($_FILES['bukti_file']['tmp_name'], $uploadDir . '/' . $safeName)) {
                    $bukti_file = 'uploads/pembayaran/' . $safeName;
                }
            }
        }

        if ($message === '') {
            $kode = $payModel->createPayment([
                'id_inap' => $id_inap,
                'id_customer' => $customer_id,
                'jenis_bayar' => $jenis_bayar,
                'metode' => $metode,
                'channel' => $channel,
                'nominal' => $nominal,
                'referensi' => $referensi,
                'bukti_file' => $bukti_file
            ]);
            if ($kode) {
                $message = "Konfirmasi pembayaran <strong>{$kode}</strong> berhasil dikirim! Staf kami akan segera memverifikasi pembayaran Anda.";
                $message_type = 'success';
                $selected_inap = $id_inap;
            } else {
                $message = 'Gagal menyimpan konfirmasi pembayaran. Silakan coba lagi.';
                $message_type = 'error';
            }
        }
    }

    // Post-Redirect-Get agar refresh (F5) di portal pelanggan tidak mengirim ulang pembayaran ganda
    if ($message !== '') {
        $_SESSION['flash_pay_msg'] = $message;
        $_SESSION['flash_pay_type'] = $message_type;
    }
    $redirectUrl = 'pembayaran.php' . ($selected_inap > 0 ? '?id_inap=' . $selected_inap : '');
    header('Location: ' . $redirectUrl);
    exit();
}

$my_payments = $payModel->getByCustomer($customer_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Online - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
    <style>
        .pay-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
            gap: 22px;
            align-items: start;
        }
        .pay-method-tabs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 16px;
        }
        .pay-method-btn {
            border: 1px solid var(--portal-border);
            background: #ffffff;
            border-radius: 12px;
            padding: 12px 10px;
            text-align: center;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.82rem;
            font-weight: 700;
            color: var(--portal-muted);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            transition: all 0.16s ease;
        }
        .pay-method-btn:hover {
            border-color: #cbd5e1;
            color: var(--portal-ink);
        }
        .pay-method-btn.active {
            border-color: var(--portal-primary);
            background: var(--portal-primary-soft);
            color: var(--portal-primary-dark);
            box-shadow: 0 0 0 2px var(--portal-primary-soft);
        }
        .pay-instruction {
            background: #f8fafc;
            border: 1px solid var(--portal-border);
            border-radius: 14px;
            padding: 16px;
            margin-bottom: 16px;
        }
        .qris-box {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .qris-svg-frame {
            width: 124px;
            height: 124px;
            padding: 10px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            flex-shrink: 0;
        }
        .account-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .account-row {
            background: #ffffff;
            border: 1px solid var(--portal-border);
            border-radius: 10px;
            padding: 10px 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .copy-btn {
            border: 1px solid var(--portal-border);
            background: #f8fafc;
            color: var(--portal-primary-dark);
            border-radius: 8px;
            padding: 5px 10px;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }
        .copy-btn:hover { background: #e0f2fe; border-color: #bae6fd; }

        .bill-preview {
            background: var(--portal-primary-soft);
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.25));
            border-radius: 14px;
            padding: 14px 16px;
            margin-bottom: 16px;
            font-size: 0.85rem;
        }
        .bill-preview-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
            color: #334155;
        }
        .bill-preview-row.total {
            border-top: 1px dashed var(--color-primary-border, rgba(2, 132, 199, 0.35));
            margin-top: 6px;
            padding-top: 8px;
            font-weight: 800;
            color: var(--portal-primary-dark);
            font-size: 0.96rem;
        }

        .pay-history-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .pay-history-item {
            border: 1px solid var(--portal-border);
            border-radius: 14px;
            padding: 14px 16px;
            background: #ffffff;
        }
        .pay-status-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .pay-status-Menunggu_Verifikasi { background: #fffbeb; color: #b45309; }
        .pay-status-Terverifikasi { background: #ecfdf5; color: #047857; }
        .pay-status-Ditolak { background: #fef2f2; color: #b91c1c; }

        @media (max-width: 900px) {
            .pay-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 520px) {
            .pay-method-tabs { grid-template-columns: 1fr; }
            .qris-box { flex-direction: column; align-items: flex-start; }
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
            <a href="track.php" class="portal-link">Live Tracking</a>
            <a href="booking.php" class="portal-link">Booking Online</a>
            <a href="pembayaran.php" class="portal-link active">Pembayaran</a>
            <a href="riwayat.php" class="portal-link">Riwayat Struk</a>
            <a href="profil.php" class="portal-link">Profil</a>
            <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
        </div>
    </nav>

    <div class="portal-container">
        <div class="portal-page-header">
            <div>
                <h2>Pembayaran Online</h2>
                <p>Bayar DP atau pelunasan kamar Pet Hotel via QRIS, Transfer Bank, atau E-Wallet dengan verifikasi cepat.</p>
            </div>
            <a href="track.php" class="portal-btn portal-btn-secondary">Lihat Live Tracking</a>
        </div>

        <?php if ($message): ?>
            <div class="portal-alert <?php echo ($message_type === 'success') ? 'portal-alert-success' : 'portal-alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="pay-grid">
            <!-- Kiri: Form Pembayaran Online -->
            <div class="portal-card" style="margin-bottom: 0;">
                <h3 style="margin: 0 0 16px; font-weight: 800; color: var(--portal-ink); font-size: 1.1rem;">Form Pembayaran Tagihan</h3>

                <?php if (empty($payable_stays)): ?>
                    <div style="text-align: center; padding: 28px 16px; color: var(--portal-muted);">
                        <div style="font-weight: 700; color: var(--portal-ink); margin-bottom: 6px;">
                            <?php echo ($paid_active_count > 0) ? 'Semua Tagihan Aktif Sudah Lunas' : 'Tidak ada tagihan aktif'; ?>
                        </div>
                        <p style="margin: 0 0 16px; font-size: 0.88rem;">
                            <?php echo ($paid_active_count > 0) ? 'Sisa pembayaran reservasi Pet Hotel Anda saat ini Rp 0. Pantau kondisi anabul di halaman Live Tracking.' : 'Anda belum memiliki reservasi Pet Hotel yang perlu dibayar saat ini.'; ?>
                        </p>
                        <a href="<?php echo ($paid_active_count > 0) ? 'track.php' : 'booking.php'; ?>" class="portal-btn">
                            <?php echo ($paid_active_count > 0) ? 'Buka Live Tracking' : 'Buat Booking Pet Hotel'; ?>
                        </a>
                    </div>
                <?php else: ?>
                    <form method="POST" enctype="multipart/form-data" id="onlinePayForm">
                        <input type="hidden" name="action" value="submit_payment">
                        <input type="hidden" name="metode" id="metodeInput" value="QRIS">

                        <div class="portal-form-group">
                            <label class="portal-label" for="id_inap">Pilih Tagihan Reservasi</label>
                            <select name="id_inap" id="id_inap" required onchange="syncBillPreview()">
                                <?php foreach ($payable_stays as $ps): ?>
                                    <option
                                        value="<?php echo (int)$ps['id_inap']; ?>"
                                        data-total="<?php echo (float)$ps['calc_total']; ?>"
                                        data-dp="<?php echo (float)($ps['uang_muka_dp'] ?? 0); ?>"
                                        data-sisa="<?php echo (float)$ps['calc_sisa']; ?>"
                                        data-status="<?php echo htmlspecialchars($ps['status_inap']); ?>"
                                        <?php echo ($selected_inap === (int)$ps['id_inap']) ? 'selected' : ''; ?>
                                    >
                                        #INAP-<?php echo (int)$ps['id_inap']; ?> — <?php echo htmlspecialchars($ps['nama_hewan']); ?> (Kamar <?php echo htmlspecialchars($ps['nomor_kandang']); ?> · Sisa <?php echo formatCurrency($ps['calc_sisa']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="bill-preview" id="billPreview">
                            <div class="bill-preview-row"><span>Estimasi Total Biaya</span><strong id="bpTotal">Rp 0</strong></div>
                            <div class="bill-preview-row"><span>DP / Sudah Dibayar</span><strong id="bpDp">Rp 0</strong></div>
                            <div class="bill-preview-row total"><span>Sisa Tagihan</span><span id="bpSisa">Rp 0</span></div>
                        </div>

                        <div class="portal-form-row">
                            <div>
                                <label class="portal-label" for="jenis_bayar">Jenis Pembayaran</label>
                                <select name="jenis_bayar" id="jenis_bayar" onchange="applyAmountPreset()">
                                    <option value="Pelunasan">Pelunasan Penuh (Sisa Tagihan)</option>
                                    <option value="DP">Uang Muka / DP (50%)</option>
                                </select>
                            </div>
                            <div>
                                <label class="portal-label" for="nominal">Nominal Bayar (Rp)</label>
                                <input type="number" name="nominal" id="nominal" min="1" step="1" required>
                            </div>
                        </div>

                        <label class="portal-label">Pilih Metode Pembayaran</label>
                        <div class="pay-method-tabs">
                            <button type="button" class="pay-method-btn active" data-method="QRIS" onclick="selectMethod('QRIS')">
                                <svg style="width:20px;height:20px;stroke:currentColor;stroke-width:1.9;fill:none;" viewBox="0 0 24 24"><rect width="5" height="5" x="3" y="3" rx="1"></rect><rect width="5" height="5" x="16" y="3" rx="1"></rect><rect width="5" height="5" x="3" y="16" rx="1"></rect><path d="M21 16h-3a2 2 0 0 0-2 2v3"></path><path d="M21 21v.01"></path><path d="M12 7v3a2 2 0 0 1-2 2H7"></path><path d="M3 12h.01"></path><path d="M12 3h.01"></path><path d="M12 16v.01"></path><path d="M16 12h1"></path><path d="M21 12v.01"></path><path d="M12 21v-1"></path></svg>
                                QRIS
                            </button>
                            <button type="button" class="pay-method-btn" data-method="Transfer_Bank" onclick="selectMethod('Transfer_Bank')">
                                <svg style="width:20px;height:20px;stroke:currentColor;stroke-width:1.9;fill:none;" viewBox="0 0 24 24"><line x1="3" x2="21" y1="22" y2="22"></line><line x1="6" x2="6" y1="18" y2="11"></line><line x1="10" x2="10" y1="18" y2="11"></line><line x1="14" x2="14" y1="18" y2="11"></line><line x1="18" x2="18" y1="18" y2="11"></line><polygon points="12 2 20 7 4 7"></polygon></svg>
                                Transfer Bank
                            </button>
                            <button type="button" class="pay-method-btn" data-method="E_Wallet" onclick="selectMethod('E_Wallet')">
                                <svg style="width:20px;height:20px;stroke:currentColor;stroke-width:1.9;fill:none;" viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"></path><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"></path><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"></path></svg>
                                E-Wallet
                            </button>
                        </div>

                        <!-- Instruksi QRIS -->
                        <div class="pay-instruction" id="panelQRIS">
                            <div class="qris-box">
                                <div class="qris-svg-frame" aria-label="Kode QRIS PetCare">
                                    <svg viewBox="0 0 100 100" width="100%" height="100%">
                                        <rect x="4" y="4" width="26" height="26" fill="none" stroke="#0f172a" stroke-width="5"/>
                                        <rect x="11" y="11" width="12" height="12" fill="#0f172a"/>
                                        <rect x="70" y="4" width="26" height="26" fill="none" stroke="#0f172a" stroke-width="5"/>
                                        <rect x="77" y="11" width="12" height="12" fill="#0f172a"/>
                                        <rect x="4" y="70" width="26" height="26" fill="none" stroke="#0f172a" stroke-width="5"/>
                                        <rect x="11" y="77" width="12" height="12" fill="#0f172a"/>
                                        <rect x="38" y="8" width="8" height="8" fill="#0f172a"/>
                                        <rect x="52" y="8" width="8" height="8" fill="var(--portal-primary, #0284c7)"/>
                                        <rect x="40" y="22" width="18" height="6" fill="#0f172a"/>
                                        <rect x="8" y="40" width="14" height="8" fill="#0f172a"/>
                                        <rect x="28" y="38" width="12" height="12" fill="var(--portal-primary, #0284c7)"/>
                                        <rect x="46" y="38" width="16" height="8" fill="#0f172a"/>
                                        <rect x="68" y="38" width="24" height="8" fill="#0f172a"/>
                                        <rect x="14" y="54" width="22" height="8" fill="#0f172a"/>
                                        <rect x="44" y="54" width="14" height="14" fill="var(--portal-primary, #0284c7)"/>
                                        <rect x="66" y="54" width="10" height="18" fill="#0f172a"/>
                                        <rect x="82" y="54" width="10" height="10" fill="#0f172a"/>
                                        <rect x="38" y="74" width="16" height="8" fill="#0f172a"/>
                                        <rect x="60" y="78" width="14" height="14" fill="#0f172a"/>
                                        <rect x="80" y="72" width="12" height="20" fill="var(--portal-primary, #0284c7)"/>
                                    </svg>
                                </div>
                                <div style="flex: 1; min-width: 180px;">
                                    <div style="font-weight: 800; color: var(--portal-ink); margin-bottom: 4px;">QRIS <?php echo htmlspecialchars(APP_NAME); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--portal-muted); margin-bottom: 8px;">NMID: ID1026008941200 · Mendukung semua aplikasi m-Banking &amp; E-Wallet.</div>
                                    <div style="font-size: 0.82rem; color: var(--portal-primary-dark); font-weight: 700;">Scan QR, masukkan nominal sesuai tagihan, lalu klik kirim konfirmasi di bawah.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Instruksi Transfer Bank -->
                        <div class="pay-instruction" id="panelTransfer_Bank" style="display: none;">
                            <div class="account-list">
                                <div class="account-row">
                                    <div>
                                        <div style="font-weight: 800; font-size: 0.86rem;">Bank BCA</div>
                                        <div style="font-size: 0.82rem; color: var(--portal-muted);">5420-8819-201 a.n. PetCare Official</div>
                                    </div>
                                    <button type="button" class="copy-btn" onclick="copyText('54208819201', this)">Salin</button>
                                </div>
                                <div class="account-row">
                                    <div>
                                        <div style="font-weight: 800; font-size: 0.86rem;">Bank Mandiri</div>
                                        <div style="font-size: 0.82rem; color: var(--portal-muted);">1370-0294-8810 a.n. PetCare Official</div>
                                    </div>
                                    <button type="button" class="copy-btn" onclick="copyText('137002948810', this)">Salin</button>
                                </div>
                                <div class="account-row">
                                    <div>
                                        <div style="font-weight: 800; font-size: 0.86rem;">Bank BRI</div>
                                        <div style="font-size: 0.82rem; color: var(--portal-muted);">0029-0100-4418-509 a.n. PetCare Official</div>
                                    </div>
                                    <button type="button" class="copy-btn" onclick="copyText('002901004418509', this)">Salin</button>
                                </div>
                            </div>
                        </div>

                        <!-- Instruksi E-Wallet -->
                        <div class="pay-instruction" id="panelE_Wallet" style="display: none;">
                            <div class="account-list">
                                <div class="account-row">
                                    <div>
                                        <div style="font-weight: 800; font-size: 0.86rem;">GoPay / OVO / DANA / ShopeePay</div>
                                        <div style="font-size: 0.82rem; color: var(--portal-muted);">0812-3456-7890 a.n. PetCare Official</div>
                                    </div>
                                    <button type="button" class="copy-btn" onclick="copyText('081234567890', this)">Salin</button>
                                </div>
                            </div>
                        </div>

                        <div class="portal-form-row">
                            <div>
                                <label class="portal-label" for="channel">Channel / Bank / Dompet</label>
                                <input type="text" name="channel" id="channel" required value="QRIS PetCare" placeholder="Contoh: BCA / GoPay / QRIS">
                            </div>
                            <div>
                                <label class="portal-label" for="referensi">No. Referensi / Nama Pengirim</label>
                                <input type="text" name="referensi" id="referensi" placeholder="Opsional (misal: Ahmad / TRF-991)">
                            </div>
                        </div>

                        <div class="portal-form-group" style="margin-bottom: 18px;">
                            <label class="portal-label" for="bukti_file">Upload Bukti Pembayaran (Opsional, JPG/PNG/PDF maks 3MB)</label>
                            <input type="file" name="bukti_file" id="bukti_file" accept=".jpg,.jpeg,.png,.webp,.pdf" style="padding: 8px 12px; background: #f8fafc;">
                        </div>

                        <button type="submit" class="portal-btn" style="width: 100%; padding: 12px;">
                            Kirim Konfirmasi Pembayaran
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Kanan: Riwayat Pembayaran Online -->
            <div class="portal-card" style="margin-bottom: 0;">
                <h3 style="margin: 0 0 16px; font-weight: 800; color: var(--portal-ink); font-size: 1.1rem;">Status Pembayaran Saya</h3>
                <?php if (empty($my_payments)): ?>
                    <div style="text-align: center; padding: 28px 12px; color: var(--portal-muted); font-size: 0.88rem;">
                        Belum ada riwayat pembayaran online yang dikirim.
                    </div>
                <?php else: ?>
                    <div class="pay-history-list">
                        <?php foreach ($my_payments as $p): ?>
                        <div class="pay-history-item">
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 6px; flex-wrap: wrap;">
                                <strong style="font-size: 0.84rem; color: var(--portal-ink);"><?php echo htmlspecialchars($p['kode_pembayaran']); ?></strong>
                                <span class="pay-status-pill pay-status-<?php echo htmlspecialchars($p['status_bayar']); ?>">
                                    <?php echo str_replace('_', ' ', $p['status_bayar']); ?>
                                </span>
                            </div>
                            <div style="font-size: 0.82rem; color: var(--portal-muted); margin-bottom: 6px;">
                                <?php echo htmlspecialchars($p['nama_hewan']); ?> (Kamar <?php echo htmlspecialchars($p['nomor_kandang']); ?>) · <?php echo htmlspecialchars($p['jenis_bayar']); ?> via <strong><?php echo htmlspecialchars($p['channel']); ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px;">
                                <strong style="font-size: 1rem; color: var(--portal-primary);"><?php echo formatCurrency($p['nominal']); ?></strong>
                                <small style="color: #94a3b8;"><?php echo formatTanggalWaktu($p['created_at']); ?></small>
                            </div>
                            <?php if (!empty($p['bukti_file'])): ?>
                            <div style="margin-top: 8px;">
                                <a href="../<?php echo htmlspecialchars($p['bukti_file']); ?>" target="_blank" style="font-size: 0.78rem; color: var(--portal-primary); font-weight: 600; text-decoration: none;">Lihat Bukti Pembayaran &rarr;</a>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($p['catatan_admin'])): ?>
                            <div style="margin-top: 8px; padding: 7px 10px; border-radius: 8px; background: #f8fafc; font-size: 0.78rem; color: #475569;">
                                Catatan Staf: <?php echo htmlspecialchars($p['catatan_admin']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function formatRp(num) {
            return 'Rp ' + Math.round(Number(num) || 0).toLocaleString('id-ID');
        }

        function syncBillPreview() {
            const sel = document.getElementById('id_inap');
            if (!sel || !sel.options.length) return;
            const opt = sel.options[sel.selectedIndex];
            const total = parseFloat(opt.dataset.total) || 0;
            const dp = parseFloat(opt.dataset.dp) || 0;
            const sisa = parseFloat(opt.dataset.sisa) || 0;

            document.getElementById('bpTotal').textContent = formatRp(total);
            document.getElementById('bpDp').textContent = formatRp(dp);
            document.getElementById('bpSisa').textContent = formatRp(sisa);
            applyAmountPreset();
        }

        function applyAmountPreset() {
            const sel = document.getElementById('id_inap');
            const jenis = document.getElementById('jenis_bayar');
            const nomInput = document.getElementById('nominal');
            if (!sel || !jenis || !nomInput) return;
            const opt = sel.options[sel.selectedIndex];
            const sisa = parseFloat(opt.dataset.sisa) || 0;
            const total = parseFloat(opt.dataset.total) || 0;
            if (sisa <= 0) {
                nomInput.value = 0;
            } else if (jenis.value === 'DP') {
                nomInput.value = Math.min(Math.round(sisa), Math.max(1000, Math.round((total * 0.5) / 1000) * 1000));
            } else {
                nomInput.value = Math.round(sisa);
            }
        }

        function selectMethod(method) {
            document.getElementById('metodeInput').value = method;
            document.querySelectorAll('.pay-method-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.method === method);
            });
            ['QRIS', 'Transfer_Bank', 'E_Wallet'].forEach(m => {
                const panel = document.getElementById('panel' + m);
                if (panel) panel.style.display = (m === method) ? 'block' : 'none';
            });
            const ch = document.getElementById('channel');
            if (ch) {
                if (method === 'QRIS') ch.value = 'QRIS PetCare';
                else if (method === 'Transfer_Bank') ch.value = 'Transfer Bank BCA';
                else ch.value = 'GoPay / E-Wallet';
            }
        }

        function copyText(text, btn) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text);
            }
            const old = btn.textContent;
            btn.textContent = 'Tersalin';
            setTimeout(() => { btn.textContent = old; }, 1400);
        }

        syncBillPreview();
    </script>
</body>
</html>
