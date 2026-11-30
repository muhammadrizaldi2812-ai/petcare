<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Hewan.php';
require_once dirname(__DIR__) . '/models/Inap.php';

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$hewanModel = new Hewan($db);
$inapModel = new Inap($db);

$error_message = '';
$success_message = '';
$resetToken = $_GET['reset'] ?? '';

// Upgrade database portal yang sudah terpasang sebelum fitur reset password.
try {
    $db->exec("ALTER TABLE customer ADD COLUMN email VARCHAR(150) NULL");
} catch (PDOException $e) {
    if (strpos(strtolower($e->getMessage()), 'duplicate column') === false) throw $e;
}
$db->exec("CREATE TABLE IF NOT EXISTS customer_password_resets (
    id_reset INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE,
    INDEX idx_customer_reset_expiry (expires_at)
) ENGINE=InnoDB");

// Handle Portal Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['customer_id']);
    unset($_SESSION['customer_nama']);
    unset($_SESSION['customer_telepon']);
    header('Location: index.php');
    exit();
}

// Handle Login / Register
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth_action = $_POST['auth_action'] ?? 'login';

    if ($auth_action === 'login') {
        $telepon = sanitizeInput($_POST['telepon']);
        $password = $_POST['password'];

        $user = $customerModel->loginPortal($telepon, $password);
        if ($user) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $user['id_customer'];
            $_SESSION['customer_nama'] = $user['nama_customer'];
            $_SESSION['customer_telepon'] = $user['telepon'];
            header('Location: index.php');
            exit();
        } else {
            $error_message = 'Nomor telepon atau password salah!';
        }
    } elseif ($auth_action === 'register') {
        $nama = sanitizeInput($_POST['nama_customer']);
        $telepon = sanitizeInput($_POST['telepon']);
        $password = $_POST['password'];
        $alamat = sanitizeInput($_POST['alamat'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Masukkan alamat email yang valid untuk akun Anda.';
        } else {

        $newId = $customerModel->create([
            'nama_customer' => $nama,
            'telepon' => $telepon,
            'password' => $password,
            'alamat' => $alamat,
            'email' => $email
        ]);

        if ($newId) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $newId;
            $_SESSION['customer_nama'] = $nama;
            $_SESSION['customer_telepon'] = $telepon;
            header('Location: index.php');
            exit();
        } else {
            $error_message = 'Pendaftaran gagal. Pastikan data terisi lengkap.';
        }
        }
    } elseif ($auth_action === 'forgot_password') {
        $email = trim($_POST['email'] ?? '');
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $token = bin2hex(random_bytes(32));
            if ($customerModel->createPasswordReset($email, hash('sha256', $token))) {
                $link = rtrim(BASE_URL, '/') . '/portal/index.php?reset=' . urlencode($token);
                $subject = 'Reset password akun PetCare';
                $body = "Halo,\n\nGunakan tautan berikut untuk membuat password baru (berlaku 1 jam):\n$link\n\nJika Anda tidak meminta reset, abaikan email ini.";
                $headers = "From: " . (getenv('PETCARE_FROM_EMAIL') ?: 'noreply@petcare.local') . "\r\n" . "Content-Type: text/plain; charset=UTF-8";
                @mail($email, $subject, $body, $headers);
            }
        }
        $success_message = 'Jika email terdaftar, tautan reset password akan dikirim.';
    } elseif ($auth_action === 'reset_password') {
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 8) {
            $error_message = 'Password baru minimal 8 karakter.';
        } elseif ($customerModel->resetPassword(hash('sha256', $token), $password)) {
            $resetToken = '';
            $success_message = 'Password berhasil diubah. Silakan masuk dengan password baru.';
        } else {
            $error_message = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
        }
    }
}

$is_logged_in = isCustomerLoggedIn();
$customer_id = $_SESSION['customer_id'] ?? null;
$my_pets = [];
$active_stays = [];

if ($is_logged_in) {
    Hewan::ensureSchema($db);
    $my_pets = $customerModel->getPets($customer_id);
    $active_stays = $inapModel->getCustomerBookings($customer_id);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Mandiri Pelanggan - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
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
        <div class="portal-menu">
            <?php if ($is_logged_in): ?>
                <a href="index.php" class="portal-link active">Beranda</a>
                <a href="my_pets.php" class="portal-link">Anabul Saya</a>
                <a href="track.php" class="portal-link">Live Tracking</a>
                <a href="booking.php" class="portal-link">Booking Online</a>
                <a href="pembayaran.php" class="portal-link">Pembayaran</a>
                <a href="riwayat.php" class="portal-link">Riwayat Struk</a>
                <a href="profil.php" class="portal-link">Profil</a>
                <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
            <?php else: ?>
                <a href="../index.php" class="portal-link">Beranda</a>
                <a href="../login.php" class="portal-btn" style="padding: 8px 16px; font-size: 0.88rem;">Masuk POS</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="portal-container">
        <?php if (!$is_logged_in): ?>
            <!-- Form Login / Registrasi Pelanggan -->
            <div class="portal-card portal-auth-card">
                <div style="text-align: center; margin-bottom: 24px;">
                    <div style="width: 56px; height: 56px; border-radius: 16px; background: linear-gradient(135deg, var(--portal-primary), var(--portal-primary-dark)); color: #fff; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.45); margin-bottom: 12px;" aria-hidden="true"><svg style="width:26px;height:26px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></div>
                    <h2 style="margin: 0; font-size: 1.45rem; font-weight: 800; letter-spacing: -0.025em; color: var(--portal-ink);">Portal Mandiri Pelanggan</h2>
                    <p style="color: var(--portal-muted); font-size: 0.92rem; margin: 6px 0 0;">
                        Masuk untuk mendaftarkan profil anabul dan reservasi kamar hotel.
                    </p>
                </div>

                <?php if ($error_message): ?>
                    <div class="portal-alert portal-alert-error">
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>
                <?php if ($success_message): ?>
                    <div class="portal-alert portal-alert-success"><?php echo htmlspecialchars($success_message); ?></div>
                <?php endif; ?>

                <?php if ($resetToken !== ''): ?>
                    <h3 style="margin-top: 0;">Buat Password Baru</h3>
                    <form method="POST">
                        <input type="hidden" name="auth_action" value="reset_password">
                        <input type="hidden" name="token" value="<?php echo htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="portal-form-group">
                            <label class="portal-label">Password baru (minimal 8 karakter)</label>
                            <input type="password" name="password" minlength="8" required>
                        </div>
                        <button type="submit" class="portal-btn" style="width: 100%; padding: 12px;">Simpan Password Baru</button>
                    </form>
                <?php else: ?>

                <!-- Tab Login / Daftar -->
                <div class="portal-tabs">
                    <button type="button" id="tabLoginBtn" class="portal-tab active" onclick="switchAuthTab('login')">
                        Masuk Akun
                    </button>
                    <button type="button" id="tabRegisterBtn" class="portal-tab" onclick="switchAuthTab('register')">
                        Daftar Baru
                    </button>
                </div>

                <!-- Form Login -->
                <form method="POST" id="formLogin">
                    <input type="hidden" name="auth_action" value="login">
                    <div class="portal-form-group">
                        <label class="portal-label">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="telepon" required placeholder="Contoh: 081234567890" value="081234567890">
                    </div>
                    <div class="portal-form-group" style="margin-bottom: 20px;">
                        <label class="portal-label">Password</label>
                        <input type="password" name="password" required placeholder="Password Anda" value="password">
                    </div>
                    <button type="submit" class="portal-btn" style="width: 100%; padding: 12px; font-size: 0.96rem;">
                        Masuk ke Akun Saya
                    </button>

                    <div style="margin-top: 16px; font-size: 0.84rem; color: var(--portal-muted); text-align: center;">
                        Demo: Telp <code>081234567890</code> / Password: <code>password</code>
                    </div>
                    <button type="button" onclick="document.getElementById('forgotForm').style.display='block'" style="display:block;margin:12px auto 0;background:none;border:0;color:var(--portal-primary);font-weight:600;cursor:pointer;font-family:inherit;">Lupa password?</button>
                </form>
                <form method="POST" id="forgotForm" style="display:none;margin-top:16px;padding-top:16px;border-top:1px solid var(--portal-border);">
                    <input type="hidden" name="auth_action" value="forgot_password">
                    <div class="portal-form-group">
                        <label class="portal-label">Email yang terdaftar</label>
                        <input type="email" name="email" required placeholder="nama@email.com">
                    </div>
                    <button type="submit" class="portal-btn" style="width:100%;padding:11px;">Kirim Tautan Reset</button>
                </form>

                <!-- Form Register -->
                <form method="POST" id="formRegister" style="display: none;">
                    <input type="hidden" name="auth_action" value="register">
                    <div class="portal-form-group">
                        <label class="portal-label">Nama Lengkap Anda</label>
                        <input type="text" name="nama_customer" required placeholder="Nama pemilik">
                    </div>
                    <div class="portal-form-group">
                        <label class="portal-label">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="telepon" required placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="portal-form-group">
                        <label class="portal-label">Email (untuk pemulihan akun)</label>
                        <input type="email" name="email" required placeholder="nama@email.com">
                    </div>
                    <div class="portal-form-group">
                        <label class="portal-label">Password</label>
                        <input type="password" name="password" required placeholder="Minimal 6 karakter">
                    </div>
                    <div class="portal-form-group" style="margin-bottom: 20px;">
                        <label class="portal-label">Alamat Domisili</label>
                        <textarea name="alamat" rows="2" placeholder="Alamat rumah..."></textarea>
                    </div>
                    <button type="submit" class="portal-btn" style="width: 100%; padding: 12px; font-size: 0.96rem;">
                        Daftar Akun Baru
                    </button>
                </form>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Dashboard Pelanggan Setelah Login -->
            <div class="portal-card portal-hero-banner">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 18px;">
                    <div>
                        <h2 style="margin: 0 0 6px 0; color: #ffffff; font-weight: 800; letter-spacing: -0.025em;">
                            Halo, <?php echo htmlspecialchars($_SESSION['customer_nama']); ?>!
                        </h2>
                        <p style="margin: 0; color: rgba(255, 255, 255, 0.85); font-size: 0.95rem;">
                            Selamat datang di Portal Layanan Mandiri PetCare. Pantau kondisi anabul kesayangan secara real-time.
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
                    <h3 style="margin: 0; color: #0f172a;">Live Tracking Penitipan (<?php echo count($live_stays); ?> Aktif)</h3>
                </div>
                <a href="track.php" style="color: var(--portal-primary); font-weight: 600; font-size: 0.9rem; text-decoration: none;">Buka Live Tracking Lengkap &rarr;</a>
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
                        <div style="font-weight: 700; color: #0f172a; font-size: 0.95rem;">Belum ada penitipan aktif saat ini</div>
                        <div style="font-size: 0.84rem; color: #64748b;">Status kamar, tahap perawatan, dan hitung mundur penjemputan akan muncul otomatis di sini saat anabul menginap.</div>
                    </div>
                </div>
                <a href="booking.php" class="portal-btn" style="padding: 9px 16px; font-size: 0.86rem;">Booking Pet Hotel</a>
            </div>
            <?php endif; ?>

            <!-- Grid Ringkasan Anabul -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h3 style="margin: 0; color: #0f172a;">Profil Anabul Saya (<?php echo count($my_pets); ?> Ekor)</h3>
                <a href="my_pets.php" style="color: var(--portal-primary); font-weight: 600; text-decoration: none;">+ Daftarkan Anabul Baru</a>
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
                            <svg style="width:15px;height:15px;stroke:currentColor;stroke-width:2;fill:none;vertical-align:-2px;margin-right:4px;" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path></svg> Reservasi Inap &rarr;
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (empty($my_pets)): ?>
                <div style="grid-column: 1 / -1; background: white; padding: 30px; text-align: center; border-radius: 12px; border: 1px dashed #cbd5e1;">
                    <p style="color: #64748b; margin-bottom: 15px;">Anda belum mendaftarkan hewan peliharaan.</p>
                    <a href="my_pets.php" class="portal-btn">+ Daftarkan Anabul Pertama</a>
                </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function switchAuthTab(type) {
            const loginForm = document.getElementById('formLogin');
            const regForm = document.getElementById('formRegister');
            const tabLogin = document.getElementById('tabLoginBtn');
            const tabReg = document.getElementById('tabRegisterBtn');

            if (type === 'login') {
                loginForm.style.display = 'block';
                regForm.style.display = 'none';
                tabLogin.className = 'portal-tab active';
                tabReg.className = 'portal-tab';
            } else {
                loginForm.style.display = 'none';
                regForm.style.display = 'block';
                tabReg.className = 'portal-tab active';
                tabLogin.className = 'portal-tab';
            }
        }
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
