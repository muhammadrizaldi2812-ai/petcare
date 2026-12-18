<?php
require_once dirname(__DIR__) . '/config/config.php';
requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();

$customer_id = (int)$_SESSION['customer_id'];
$message = '';
$message_type = '';

// Pastikan kolom soft-hide riwayat tersedia di tabel penjualan (aman untuk pembukuan POS)
try {
    $db->exec("ALTER TABLE penjualan ADD COLUMN hidden_by_customer TINYINT(1) NOT NULL DEFAULT 0");
} catch (PDOException $e) {
    if (strpos(strtolower($e->getMessage()), 'duplicate column') === false) {
        // abaikan jika sudah ada
    }
}

// Ambil data pelanggan terkini
$stmtCust = $db->prepare("SELECT * FROM customer WHERE id_customer = :id LIMIT 1");
$stmtCust->execute([':id' => $customer_id]);
$customer = $stmtCust->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    header('Location: index.php?action=logout');
    exit();
}

// Handle POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $nama = sanitizeInput($_POST['nama_customer'] ?? '');
        $telepon = sanitizeInput($_POST['telepon'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $alamat = sanitizeInput($_POST['alamat'] ?? '');

        if ($nama === '' || $telepon === '') {
            $message = 'Nama lengkap dan nomor telepon wajib diisi.';
            $message_type = 'error';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = 'Format alamat email tidak valid.';
            $message_type = 'error';
        } else {
            $upd = $db->prepare("UPDATE customer SET nama_customer = :nama, telepon = :telp, email = :email, alamat = :alamat WHERE id_customer = :id");
            $ok = $upd->execute([
                ':nama' => $nama,
                ':telp' => $telepon,
                ':email' => ($email !== '') ? $email : null,
                ':alamat' => $alamat,
                ':id' => $customer_id,
            ]);
            if ($ok) {
                $_SESSION['customer_nama'] = $nama;
                $_SESSION['customer_telepon'] = $telepon;
                $customer['nama_customer'] = $nama;
                $customer['telepon'] = $telepon;
                $customer['email'] = $email;
                $customer['alamat'] = $alamat;
                $message = 'Profil akun Anda berhasil diperbarui.';
                $message_type = 'success';
            } else {
                $message = 'Gagal memperbarui profil. Silakan coba lagi.';
                $message_type = 'error';
            }
        }
    } elseif ($action === 'change_password') {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($oldPass, (string)$customer['password'])) {
            $message = 'Password saat ini tidak sesuai.';
            $message_type = 'error';
        } elseif (strlen($newPass) < 6) {
            $message = 'Password baru minimal 6 karakter.';
            $message_type = 'error';
        } elseif ($newPass !== $confirmPass) {
            $message = 'Konfirmasi password baru tidak cocok.';
            $message_type = 'error';
        } else {
            $hash = password_hash($newPass, PASSWORD_BCRYPT);
            $upd = $db->prepare("UPDATE customer SET password = :pw WHERE id_customer = :id");
            if ($upd->execute([':pw' => $hash, ':id' => $customer_id])) {
                $customer['password'] = $hash;
                $message = 'Password akun berhasil diubah.';
                $message_type = 'success';
            } else {
                $message = 'Gagal mengubah password.';
                $message_type = 'error';
            }
        }
    } elseif ($action === 'hide_history') {
        $upd = $db->prepare("UPDATE penjualan SET hidden_by_customer = 1 WHERE id_customer = :id");
        if ($upd->execute([':id' => $customer_id])) {
            $message = 'Riwayat transaksi berhasil disembunyikan dari tampilan portal Anda (arsip pembukuan toko tetap aman).';
            $message_type = 'success';
        }
    } elseif ($action === 'restore_history') {
        $upd = $db->prepare("UPDATE penjualan SET hidden_by_customer = 0 WHERE id_customer = :id");
        if ($upd->execute([':id' => $customer_id])) {
            $message = 'Seluruh riwayat transaksi Anda telah ditampilkan kembali di halaman Riwayat Struk.';
            $message_type = 'success';
        }
    }
}

// Hitung transaksi tampil & tersembunyi
$stmtCnt = $db->prepare("SELECT
    SUM(CASE WHEN hidden_by_customer = 0 THEN 1 ELSE 0 END) AS visible_cnt,
    SUM(CASE WHEN hidden_by_customer = 1 THEN 1 ELSE 0 END) AS hidden_cnt
    FROM penjualan WHERE id_customer = :id");
$stmtCnt->execute([':id' => $customer_id]);
$txCounts = $stmtCnt->fetch(PDO::FETCH_ASSOC);
$visibleTx = (int)($txCounts['visible_cnt'] ?? 0);
$hiddenTx = (int)($txCounts['hidden_cnt'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Akun - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.2">
    <style>
        .prof-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
            gap: 22px;
            align-items: start;
        }
        .prof-stack {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }
        .prof-avatar-row {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 18px;
            margin-bottom: 18px;
            border-bottom: 1px solid #f1f5f9;
        }
        .prof-avatar {
            width: 54px;
            height: 54px;
            min-width: 54px;
            border-radius: 16px;
            background: linear-gradient(135deg, var(--portal-primary), var(--portal-primary-dark));
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            font-weight: 800;
            flex-shrink: 0;
        }
        .prof-danger-box {
            background: #f8fafc;
            border: 1px solid var(--portal-border);
            border-radius: 14px;
            padding: 16px;
            font-size: 0.86rem;
            color: #475569;
        }
        .prof-btn-danger-outline {
            background: #ffffff;
            color: #dc2626;
            border: 1px solid #fecaca;
            box-shadow: none;
        }
        .prof-btn-danger-outline:hover {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fca5a5;
            box-shadow: none;
        }
        @media (max-width: 860px) {
            .prof-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <?php require __DIR__ . '/_nav.php'; ?>
    </nav>

    <div class="portal-container">
        <?php require __DIR__ . '/_subnav.php'; ?>
        <div class="portal-page-header">
            <div>
                <h2>Profil Pemilik Akun</h2>
                <p>Perbarui data diri, ubah kata sandi, dan atur privasi tampilan riwayat transaksi Anda.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="portal-alert <?php echo ($message_type === 'success') ? 'portal-alert-success' : 'portal-alert-error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="prof-grid">
            <!-- Kiri: Edit Data Pemilik -->
            <div class="portal-card" style="margin-bottom: 0;">
                <div class="prof-avatar-row">
                    <div class="prof-avatar"><?php echo strtoupper(substr($customer['nama_customer'], 0, 1)); ?></div>
                    <div style="min-width: 0;">
                        <h3 style="margin: 0 0 2px; font-size: 1.15rem; font-weight: 800; color: var(--portal-ink);">
                            <?php echo htmlspecialchars($customer['nama_customer']); ?>
                        </h3>
                        <small style="color: var(--portal-muted);">Member Portal Pelanggan</small>
                    </div>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="portal-form-group">
                        <label class="portal-label" for="nama_customer">Nama Lengkap</label>
                        <input type="text" id="nama_customer" name="nama_customer" required value="<?php echo htmlspecialchars($customer['nama_customer']); ?>">
                    </div>
                    <div class="portal-form-row">
                        <div>
                            <label class="portal-label" for="telepon">Nomor Telepon / WhatsApp</label>
                            <input type="text" id="telepon" name="telepon" required value="<?php echo htmlspecialchars($customer['telepon']); ?>">
                        </div>
                        <div>
                            <label class="portal-label" for="email">Email Pemulihan Akun</label>
                            <input type="email" id="email" name="email" placeholder="nama@email.com" value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="portal-form-group" style="margin-bottom: 20px;">
                        <label class="portal-label" for="alamat">Alamat Domisili</label>
                        <textarea id="alamat" name="alamat" rows="3" placeholder="Alamat lengkap..."><?php echo htmlspecialchars($customer['alamat'] ?? ''); ?></textarea>
                    </div>
                    <button type="submit" class="portal-btn" style="width: 100%; padding: 11px;">
                        Simpan Perubahan Profil
                    </button>
                </form>
            </div>

            <!-- Kanan: Ganti Password + Privasi Riwayat -->
            <div class="prof-stack">
                <div class="portal-card" style="margin-bottom: 0;">
                    <h3 style="margin: 0 0 14px; font-size: 1.05rem; font-weight: 800; color: var(--portal-ink);">Keamanan &amp; Password</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="change_password">
                        <div class="portal-form-group">
                            <label class="portal-label" for="old_password">Password Saat Ini</label>
                            <input type="password" id="old_password" name="old_password" required placeholder="••••••••">
                        </div>
                        <div class="portal-form-row">
                            <div>
                                <label class="portal-label" for="new_password">Password Baru</label>
                                <input type="password" id="new_password" name="new_password" required minlength="6" placeholder="Min. 6 karakter">
                            </div>
                            <div>
                                <label class="portal-label" for="confirm_password">Ulangi Password Baru</label>
                                <input type="password" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Ulangi password">
                            </div>
                        </div>
                        <button type="submit" class="portal-btn portal-btn-secondary" style="width: 100%;">
                            Perbarui Password
                        </button>
                    </form>
                </div>

                <div class="portal-card" style="margin-bottom: 0;">
                    <h3 style="margin: 0 0 10px; font-size: 1.05rem; font-weight: 800; color: var(--portal-ink);">Privasi Riwayat Transaksi</h3>
                    <div class="prof-danger-box">
                        <p style="margin: 0 0 12px; line-height: 1.55;">
                            Saat ini terdapat <strong><?php echo $visibleTx; ?> transaksi tampil</strong> dan <strong><?php echo $hiddenTx; ?> transaksi disembunyikan</strong> di halaman Riwayat Struk Anda.
                            Menyembunyikan riwayat hanya membersihkan tampilan di portal Anda tanpa mengganggu catatan pembukuan toko.
                        </p>
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <?php if ($visibleTx > 0): ?>
                            <form method="POST" style="flex: 1; margin: 0;" onsubmit="return confirm('Sembunyikan seluruh riwayat transaksi dari tampilan portal Anda?');">
                                <input type="hidden" name="action" value="hide_history">
                                <button type="submit" class="portal-btn prof-btn-danger-outline" style="width: 100%; font-size: 0.84rem; padding: 9px 12px;">
                                    Bersihkan Tampilan Riwayat
                                </button>
                            </form>
                            <?php endif; ?>

                            <?php if ($hiddenTx > 0): ?>
                            <form method="POST" style="flex: 1; margin: 0;">
                                <input type="hidden" name="action" value="restore_history">
                                <button type="submit" class="portal-btn portal-btn-secondary" style="width: 100%; font-size: 0.84rem; padding: 9px 12px;">
                                    Tampilkan Kembali (<?php echo $hiddenTx; ?>)
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top: 20px;">
            <a href="index.php?action=logout" class="portal-btn prof-btn-danger-outline" style="width: 100%; padding: 12px; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-weight: 700;">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" x2="9" y1="12" y2="12"></line>
                </svg>
                Keluar dari Akun
            </a>
        </div>
    </div>
</body>
</html>
