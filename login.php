<?php
require_once 'config/config.php';
require_once 'models/User.php';
require_once 'models/Customer.php';
require_once 'models/PasswordReset.php';
require_once 'classes/Mailer.php';

// Redirect otomatis jika sudah login (staf atau pelanggan)
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
if (isCustomerLoggedIn()) {
    header('Location: portal/index.php');
    exit();
}

$error_message = '';
$success_message = '';
if (!empty($_SESSION['oauth_flash_error'])) {
    $error_message = (string)$_SESSION['oauth_flash_error'];
    unset($_SESSION['oauth_flash_error']);
}
$local_otp_code = null;
$resetToken = $_GET['reset'] ?? '';
$requestedTab = $_GET['tab'] ?? '';
$activeView = 'login'; // login | register | forgot | verify_otp

if ($requestedTab === 'register') {
    $activeView = 'register';
} elseif ($requestedTab === 'forgot') {
    $activeView = 'forgot';
} elseif ($requestedTab === 'verify_otp' && !empty($_SESSION['otp_reset_email'])) {
    $activeView = 'verify_otp';
}

$identifier_val = '';
$otpTargetEmail = $_SESSION['otp_reset_email'] ?? '';
$pendingOAuth = $_SESSION['oauth_pending_signup'] ?? null;
$pendingRegister = $_SESSION['pending_register'] ?? null;
if ($pendingOAuth && $activeView === 'login' && !empty($_GET['oauth'])) {
    $activeView = 'register';
} elseif ($requestedTab === 'verify_register_otp' && !empty($pendingRegister)) {
    $activeView = 'verify_register_otp';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    $userModel = new User($db);
    $customerModel = new Customer($db);
    $passwordReset = new PasswordReset($db);

    PasswordReset::ensureSchema($db);
    $db->exec("CREATE TABLE IF NOT EXISTS customer_password_resets (
        id_reset INT AUTO_INCREMENT PRIMARY KEY,
        id_customer INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        expires_at DATETIME NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE,
        INDEX idx_customer_reset_expiry (expires_at)
    ) ENGINE=InnoDB");

    $auth_action = $_POST['auth_action'] ?? 'login';

    if ($auth_action === 'login') {
        $activeView = 'login';
        $identifier = sanitizeInput($_POST['identifier'] ?? ($_POST['username'] ?? ''));
        $password = $_POST['password'] ?? '';
        $identifier_val = $identifier;

        if ($identifier !== '' && $password !== '') {
            // 1. Autentikasi otomatis sebagai Staf Internal (Admin / Kasir)
            if ($userModel->login($identifier, $password)) {
                session_regenerate_id(true);
                unset($_SESSION['customer_id'], $_SESSION['customer_nama'], $_SESSION['customer_telepon']);

                $_SESSION['user_id'] = $userModel->id;
                $_SESSION['username'] = $userModel->username;
                $_SESSION['nama_lengkap'] = $userModel->nama;
                $_SESSION['user_role'] = $userModel->role;

                header('Location: dashboard.php');
                exit();
            }

            // 2. Autentikasi otomatis sebagai Pelanggan / Customer (No. Telepon atau Email)
            $customer = $customerModel->loginPortal($identifier, $password);
            if ($customer) {
                session_regenerate_id(true);
                unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role']);

                $_SESSION['customer_id'] = $customer['id_customer'];
                $_SESSION['customer_nama'] = $customer['nama_customer'];
                $_SESSION['customer_telepon'] = $customer['telepon'];

                header('Location: portal/index.php');
                exit();
            }

            $error_message = 'Username / nomor telepon / email atau password salah!';
        } else {
            $error_message = 'Username / nomor telepon dan password harus diisi!';
        }
    } elseif ($auth_action === 'register') {
        $activeView = 'register';
        $nama = sanitizeInput($_POST['nama_customer'] ?? '');
        $telepon = sanitizeInput($_POST['telepon'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $alamat = sanitizeInput($_POST['alamat'] ?? '');
        $email = strtolower(trim($pendingOAuth['email'] ?? ($_POST['email'] ?? '')));

        if ($nama === '' || $telepon === '' || $password === '') {
            $error_message = 'Nama, nomor telepon, dan password wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Masukkan alamat email yang valid untuk akun Anda.';
        } elseif (strlen($password) < 6) {
            $error_message = 'Password minimal 6 karakter.';
        } elseif ($password !== $confirmPassword) {
            $error_message = 'Konfirmasi password tidak cocok.';
        } else {
            // Cek duplikasi email
            $chkCust = $db->prepare("SELECT id_customer FROM customer WHERE LOWER(email) = :email LIMIT 1");
            $chkCust->execute([':email' => $email]);
            $chkUser = $db->prepare("SELECT id_user FROM users WHERE LOWER(email) = :email LIMIT 1");
            $chkUser->execute([':email' => $email]);

            if ($chkCust->fetchColumn() || $chkUser->fetchColumn()) {
                $error_message = 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan Lupa Password.';
            } elseif ($pendingOAuth && !empty($pendingOAuth['email'])) {
                // Email sudah terverifikasi oleh Google/Apple -> langsung buat akun
                $newId = $customerModel->create([
                    'nama_customer' => $nama,
                    'telepon' => $telepon,
                    'password' => $password,
                    'alamat' => $alamat,
                    'email' => $email
                ]);

                if ($newId) {
                    if (!empty($pendingOAuth['provider']) && !empty($pendingOAuth['subject'])) {
                        require_once 'classes/OAuthHelper.php';
                        OAuthHelper::ensureSchema($db);
                        $db->prepare("UPDATE customer SET oauth_provider = :p, oauth_subject = :s WHERE id_customer = :id")
                            ->execute([
                                ':p' => $pendingOAuth['provider'],
                                ':s' => $pendingOAuth['subject'],
                                ':id' => $newId
                            ]);
                    }
                    unset($_SESSION['oauth_pending_signup'], $_SESSION['pending_register']);
                    session_regenerate_id(true);
                    unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role']);

                    $_SESSION['customer_id'] = $newId;
                    $_SESSION['customer_nama'] = $nama;
                    $_SESSION['customer_telepon'] = $telepon;

                    header('Location: portal/index.php');
                    exit();
                } else {
                    $error_message = 'Pendaftaran gagal. Pastikan data terisi lengkap.';
                }
            } else {
                // Pendaftaran manual -> kirim kode OTP 6 digit ke email untuk verifikasi
                $regOtp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $mailer = new Mailer($db);
                $sendResult = $mailer->sendRegistrationOtpEmail($email, $nama, $regOtp, PasswordReset::OTP_EXPIRY_MINUTES);

                if ($sendResult['sent']) {
                    $_SESSION['pending_register'] = [
                        'nama_customer' => $nama,
                        'telepon' => $telepon,
                        'email' => $email,
                        'alamat' => $alamat,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'otp_hash' => hash('sha256', $regOtp),
                        'expires_at' => time() + (PasswordReset::OTP_EXPIRY_MINUTES * 60),
                        'sent_at' => time(),
                        'attempts' => 0,
                    ];
                    $pendingRegister = $_SESSION['pending_register'];
                    $activeView = 'verify_register_otp';
                    $masked = PasswordReset::maskEmail($email);

                    if ($sendResult['driver'] === 'local_db') {
                        $local_otp_code = $regOtp;
                        $success_message = "Kode OTP verifikasi pendaftaran telah dibuat untuk {$masked} (berlaku " . PasswordReset::OTP_EXPIRY_MINUTES . ' menit).';
                    } else {
                        $success_message = "Kode OTP 6 digit telah dikirim ke {$masked}. Cek kotak masuk atau folder Spam Anda untuk menyelesaikan pendaftaran.";
                    }
                } else {
                    $error_message = $sendResult['error'] ?: 'Gagal mengirim kode OTP verifikasi ke email Anda.';
                }
            }
        }
    } elseif ($auth_action === 'resend_register_otp') {
        $activeView = 'verify_register_otp';
        $pendingRegister = $_SESSION['pending_register'] ?? null;
        if (!$pendingRegister) {
            $activeView = 'register';
            $error_message = 'Sesi pendaftaran tidak ditemukan. Silakan isi form pendaftaran kembali.';
        } else {
            $cooldown = 60 - (time() - (int)($pendingRegister['sent_at'] ?? 0));
            if ($cooldown > 0) {
                $error_message = "Tunggu {$cooldown} detik sebelum mengirim ulang kode OTP.";
            } else {
                $regOtp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $mailer = new Mailer($db);
                $sendResult = $mailer->sendRegistrationOtpEmail(
                    $pendingRegister['email'],
                    $pendingRegister['nama_customer'],
                    $regOtp,
                    PasswordReset::OTP_EXPIRY_MINUTES
                );
                if ($sendResult['sent']) {
                    $_SESSION['pending_register']['otp_hash'] = hash('sha256', $regOtp);
                    $_SESSION['pending_register']['expires_at'] = time() + (PasswordReset::OTP_EXPIRY_MINUTES * 60);
                    $_SESSION['pending_register']['sent_at'] = time();
                    $_SESSION['pending_register']['attempts'] = 0;
                    $pendingRegister = $_SESSION['pending_register'];
                    $masked = PasswordReset::maskEmail($pendingRegister['email']);
                    if ($sendResult['driver'] === 'local_db') {
                        $local_otp_code = $regOtp;
                    }
                    $success_message = "Kode OTP baru telah dikirim ulang ke {$masked}.";
                } else {
                    $error_message = $sendResult['error'] ?: 'Gagal mengirim ulang kode OTP.';
                }
            }
        }
    } elseif ($auth_action === 'verify_register_otp') {
        $activeView = 'verify_register_otp';
        $pendingRegister = $_SESSION['pending_register'] ?? null;
        $otpInput = preg_replace('/\D+/', '', (string)($_POST['reg_otp_code'] ?? ''));

        if (!$pendingRegister) {
            $activeView = 'register';
            $error_message = 'Sesi pendaftaran kedaluwarsa. Silakan daftar ulang.';
        } elseif (time() > (int)$pendingRegister['expires_at']) {
            $error_message = 'Kode OTP sudah kedaluwarsa. Silakan klik Kirim Ulang OTP.';
        } elseif ((int)$pendingRegister['attempts'] >= PasswordReset::MAX_ATTEMPTS) {
            $error_message = 'Terlalu banyak percobaan salah. Silakan klik Kirim Ulang OTP baru.';
        } elseif (strlen($otpInput) !== 6 || !hash_equals($pendingRegister['otp_hash'], hash('sha256', $otpInput))) {
            $_SESSION['pending_register']['attempts'] = (int)$pendingRegister['attempts'] + 1;
            $pendingRegister = $_SESSION['pending_register'];
            $remaining = max(0, PasswordReset::MAX_ATTEMPTS - (int)$pendingRegister['attempts']);
            $error_message = $remaining > 0
                ? "Kode OTP salah. Sisa percobaan: {$remaining} kali."
                : 'Kode OTP terkunci karena terlalu banyak salah. Silakan klik Kirim Ulang OTP.';
        } else {
            $newId = $customerModel->create([
                'nama_customer' => $pendingRegister['nama_customer'],
                'telepon' => $pendingRegister['telepon'],
                'password_hash' => $pendingRegister['password_hash'],
                'alamat' => $pendingRegister['alamat'],
                'email' => $pendingRegister['email'],
            ]);

            if ($newId) {
                $nama = $pendingRegister['nama_customer'];
                $telepon = $pendingRegister['telepon'];
                unset($_SESSION['pending_register'], $_SESSION['oauth_pending_signup']);
                session_regenerate_id(true);
                unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role']);

                $_SESSION['customer_id'] = $newId;
                $_SESSION['customer_nama'] = $nama;
                $_SESSION['customer_telepon'] = $telepon;

                header('Location: portal/index.php');
                exit();
            } else {
                $error_message = 'Gagal menyimpan akun. Silakan coba lagi.';
            }
        }
    } elseif ($auth_action === 'request_otp' || $auth_action === 'resend_otp') {
        $activeView = 'forgot';
        $lookup = ($auth_action === 'resend_otp')
            ? ($_SESSION['otp_reset_email'] ?? '')
            : trim($_POST['recovery_identifier'] ?? ($_POST['email'] ?? ''));

        $lastSent = (int)($_SESSION['otp_sent_at'] ?? 0);
        $cooldownRemaining = 60 - (time() - $lastSent);

        if ($auth_action === 'resend_otp' && $cooldownRemaining > 0) {
            $activeView = 'verify_otp';
            $otpTargetEmail = $_SESSION['otp_reset_email'] ?? '';
            $error_message = "Tunggu {$cooldownRemaining} detik sebelum mengirim ulang kode OTP.";
        } elseif ($lookup === '') {
            $error_message = 'Masukkan email, username, atau nomor telepon yang terdaftar.';
        } else {
            $account = $passwordReset->findAccount($lookup);
            if (!$account) {
                $error_message = 'Akun tidak ditemukan atau belum memiliki alamat email terdaftar.';
            } else {
                $otpCode = $passwordReset->createOtp(
                    $account['account_type'],
                    $account['account_id'],
                    $account['email']
                );

                $mailer = new Mailer($db);
                $sendResult = $mailer->sendOtpEmail(
                    $account['email'],
                    $account['name'],
                    $otpCode,
                    PasswordReset::OTP_EXPIRY_MINUTES
                );

                if ($sendResult['sent']) {
                    $_SESSION['otp_reset_email'] = $account['email'];
                    $_SESSION['otp_sent_at'] = time();
                    $otpTargetEmail = $account['email'];
                    $activeView = 'verify_otp';
                    $masked = PasswordReset::maskEmail($account['email']);

                    if ($sendResult['driver'] === 'local_db') {
                        $local_otp_code = $otpCode;
                        $success_message = "Kode OTP 6 digit telah dibuat dan tersimpan di database untuk {$masked} (berlaku " . PasswordReset::OTP_EXPIRY_MINUTES . ' menit).';
                    } else {
                        $success_message = "Kode OTP 6 digit telah dikirim ke {$masked}. Cek kotak masuk atau folder Spam Anda (berlaku " . PasswordReset::OTP_EXPIRY_MINUTES . ' menit).';
                    }
                } else {
                    $db->prepare("UPDATE password_reset_otps SET used_at = NOW() WHERE account_type = :type AND account_id = :id AND used_at IS NULL")
                        ->execute([':type' => $account['account_type'], ':id' => $account['account_id']]);
                    $error_message = $sendResult['error'] ?: 'Gagal mengirim email OTP. Pastikan pengaturan SMTP sudah benar.';
                }
            }
        }
    } elseif ($auth_action === 'verify_otp_reset') {
        $activeView = 'verify_otp';
        $targetEmail = trim($_POST['otp_email'] ?? ($_SESSION['otp_reset_email'] ?? ''));
        $otpTargetEmail = $targetEmail;
        $otpCode = $_POST['otp_code'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($newPassword !== $confirmPassword) {
            $error_message = 'Konfirmasi password baru tidak cocok.';
        } else {
            $res = $passwordReset->verifyAndReset($targetEmail, $otpCode, $newPassword);
            if ($res['ok']) {
                unset($_SESSION['otp_reset_email'], $_SESSION['otp_sent_at']);
                $otpTargetEmail = '';
                $activeView = 'login';
                $success_message = $res['message'];
            } else {
                $error_message = $res['message'];
            }
        }
    } elseif ($auth_action === 'reset_password') {
        // Kompatibilitas tautan reset lama (?reset=token)
        $token = $_POST['token'] ?? '';
        $password = $_POST['password'] ?? '';
        if (strlen($password) < 6) {
            $error_message = 'Password baru minimal 6 karakter.';
        } elseif ($customerModel->resetPassword(hash('sha256', $token), $password)) {
            $resetToken = '';
            $activeView = 'login';
            $success_message = 'Password berhasil diubah. Silakan masuk dengan password baru.';
        } else {
            $error_message = 'Tautan reset tidak valid atau sudah kedaluwarsa.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - PetCare</title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .auth-tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
            padding: 5px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            margin-bottom: 20px;
        }
        .auth-tab {
            border: none;
            background: transparent;
            color: #64748b;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            padding: 9px 12px;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .auth-tab.active {
            background: #ffffff;
            color: var(--color-primary-dark, #0369a1);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
        }
        .auth-link-btn {
            display: block;
            margin: 14px auto 0;
            background: none;
            border: 0;
            color: var(--color-primary, #0284c7);
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            font-family: inherit;
        }
        .auth-link-btn:hover {
            text-decoration: underline;
        }
        .otp-input {
            text-align: center;
            font-family: 'JetBrains Mono', monospace;
            font-size: 22px !important;
            font-weight: 700;
            letter-spacing: 8px;
            padding: 12px !important;
        }
        .otp-target-badge {
            background: var(--color-primary-soft, #f0f9ff);
            border: 1px solid var(--color-primary-border, #bae6fd);
            color: var(--color-primary-dark, #0369a1);
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 13px;
            margin-bottom: 16px;
            line-height: 1.5;
        }
        .otp-dev-box {
            background: #fffbeb;
            border: 1px dashed #f59e0b;
            color: #92400e;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }
        .otp-dev-code {
            display: inline-block;
            margin-top: 6px;
            padding: 4px 14px;
            background: #ffffff;
            border: 1px solid #fcd34d;
            border-radius: 8px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 20px;
            font-weight: 800;
            letter-spacing: 6px;
            color: #b45309;
        }
        .otp-actions-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-top: 14px;
            flex-wrap: wrap;
        }
        .login-form textarea {
            width: 100%;
            padding: 10px 13px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-family: inherit;
            font-size: 14px;
            color: #0f172a;
            background: #ffffff;
            resize: vertical;
        }
        .login-form textarea:focus {
            outline: none;
            border-color: var(--color-primary, #0284c7);
            box-shadow: 0 0 0 3px var(--color-primary-soft, rgba(2, 132, 199, 0.14));
        }
        .social-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 18px 0 14px;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 600;
        }
        .social-divider::before,
        .social-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e2e8f0;
        }
        .social-auth-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .social-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 12px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .social-btn-google {
            background: #ffffff;
            color: #0f172a;
            border: 1px solid #cbd5e1;
        }
        .social-btn-google:hover {
            background: #f8fafc;
            color: #0f172a;
            border-color: #94a3b8;
            transform: translateY(-1px);
            box-shadow: 0 4px 10px rgba(15, 23, 42, 0.06);
        }
        .social-btn-apple {
            background: #0f172a;
            color: #ffffff;
            border: 1px solid #0f172a;
        }
        .social-btn-apple:hover {
            background: #1e293b;
            color: #ffffff;
            border-color: #1e293b;
            transform: translateY(-1px);
            box-shadow: 0 6px 14px rgba(15, 23, 42, 0.18);
        }
        @media (max-width: 420px) {
            .social-auth-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="login-page" id="loginSpotlight">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-pill">
                    <span class="login-pill-dot"></span>
                    <span>Layanan PetCare</span>
                </div>
                <div>
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, var(--color-primary, #0284c7) 0%, var(--color-primary-dark, #0369a1) 100%); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 8px 20px -4px var(--color-primary-shadow, rgba(2, 132, 199, 0.45)); margin-bottom: 10px;" aria-hidden="true">
                        <svg style="width: 26px; height: 26px; stroke: currentColor; stroke-width: 1.9; fill: none; stroke-linecap: round; stroke-linejoin: round;" viewBox="0 0 24 24">
                            <circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle>
                            <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                        </svg>
                    </div>
                </div>
                <h1>PetCare</h1>
                <p>Masuk ke akun Anda untuk mengakses layanan PetCare</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if ($local_otp_code !== null): ?>
                <div class="otp-dev-box">
                    <div><strong>Kode OTP Anda</strong> (tersimpan di tabel <code>password_reset_otps</code> &amp; <code>email_outbox</code>):</div>
                    <div class="otp-dev-code"><?php echo htmlspecialchars($local_otp_code); ?></div>
                    <div style="margin-top: 6px; font-size: 11.5px;">Isi SMTP Gmail di file <code>.env</code> kapan saja jika ingin mengirim ke inbox email eksternal.</div>
                </div>
            <?php endif; ?>

            <?php if ($resetToken !== ''): ?>
                <form method="POST" class="login-form">
                    <input type="hidden" name="auth_action" value="reset_password">
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($resetToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="form-group">
                        <label for="new_password_token">Password Baru (minimal 6 karakter)</label>
                        <input type="password" id="new_password_token" name="password" minlength="6" required autocomplete="new-password" placeholder="Masukkan password baru">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="bi bi-check2-circle"></i> Simpan Password Baru
                    </button>
                </form>
            <?php else: ?>
                <div class="auth-tabs" id="authTabsBar" role="tablist" style="<?php echo in_array($activeView, ['forgot', 'verify_otp', 'verify_register_otp'], true) ? 'display:none;' : ''; ?>">
                    <button type="button" id="tabLoginBtn" class="auth-tab <?php echo $activeView === 'login' ? 'active' : ''; ?>" onclick="switchAuthView('login')">
                        Masuk Akun
                    </button>
                    <button type="button" id="tabRegisterBtn" class="auth-tab <?php echo $activeView === 'register' ? 'active' : ''; ?>" onclick="switchAuthView('register')">
                        Daftar Akun
                    </button>
                </div>

                <!-- Form Login Terpadu (Staf & Pelanggan) -->
                <form method="POST" id="formLogin" class="login-form" style="<?php echo $activeView === 'login' ? '' : 'display:none;'; ?>">
                    <input type="hidden" name="auth_action" value="login">
                    <div class="form-group">
                        <label for="identifier">Username / No. Telepon / Email</label>
                        <input type="text" id="identifier" name="identifier" required autocomplete="username"
                               placeholder="Masukkan username, no. telp, atau email"
                               value="<?php echo htmlspecialchars($identifier_val); ?>">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
                    </div>

                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="bi bi-box-arrow-in-right"></i> Masuk ke Sistem
                    </button>

                    <button type="button" class="auth-link-btn" onclick="switchAuthView('forgot')">
                        Lupa password?
                    </button>
                </form>

                <!-- Step 1: Lupa Password (Kirim OTP 6 Digit) -->
                <form method="POST" id="formForgot" class="login-form" style="<?php echo $activeView === 'forgot' ? '' : 'display:none;'; ?>">
                    <input type="hidden" name="auth_action" value="request_otp">
                    <div class="otp-target-badge">
                        <strong>Lupa Password?</strong><br>
                        Masukkan username, no. telp, atau email terdaftar. Sistem akan mengirim kode <strong>OTP 6 digit</strong> ke email akun Anda.
                    </div>
                    <div class="form-group">
                        <label for="recovery_identifier">Email / Username / No. Telepon</label>
                        <input type="text" id="recovery_identifier" name="recovery_identifier" required
                               placeholder="nama@email.com / username / 08xxxx"
                               value="<?php echo htmlspecialchars($_POST['recovery_identifier'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="bi bi-arrow-right-circle"></i> Lanjutkan
                    </button>
                    <button type="button" class="auth-link-btn" onclick="switchAuthView('login')">
                        &larr; Kembali ke Masuk Akun
                    </button>
                </form>

                <!-- Step 2: Verifikasi OTP & Buat Password Baru -->
                <div id="panelVerifyOtp" style="<?php echo $activeView === 'verify_otp' ? '' : 'display:none;'; ?>">
                    <div class="otp-target-badge">
                        <strong>Verifikasi OTP &amp; Reset Password</strong><br>
                        Email tujuan: <strong><?php echo htmlspecialchars(PasswordReset::maskEmail($otpTargetEmail ?: '-')); ?></strong>
                    </div>

                    <form method="POST" class="login-form">
                        <input type="hidden" name="auth_action" value="verify_otp_reset">
                        <input type="hidden" name="otp_email" value="<?php echo htmlspecialchars($otpTargetEmail); ?>">
                        <div class="form-group">
                            <label for="otp_code">Kode OTP (6 Digit)</label>
                            <input type="text" id="otp_code" name="otp_code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                                   autocomplete="one-time-code" placeholder="000000">
                        </div>
                        <div class="form-group">
                            <label for="new_password">Password Baru</label>
                            <input type="password" id="new_password" name="new_password" minlength="6" required
                                   autocomplete="new-password" placeholder="Minimal 6 karakter">
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Konfirmasi Password Baru</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="6" required
                                   autocomplete="new-password" placeholder="Ulangi password baru">
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="bi bi-shield-check"></i> Verifikasi OTP &amp; Reset Password
                        </button>
                    </form>

                    <div class="otp-actions-row">
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="auth_action" value="resend_otp">
                            <button type="submit" class="auth-link-btn" style="margin: 0;">
                                <i class="bi bi-arrow-clockwise"></i> Kirim Ulang OTP
                            </button>
                        </form>
                        <button type="button" class="auth-link-btn" style="margin: 0; color: #64748b;" onclick="switchAuthView('forgot')">
                            Ganti Email / Akun
                        </button>
                    </div>
                    <button type="button" class="auth-link-btn" onclick="switchAuthView('login')">
                        &larr; Kembali ke Masuk Akun
                    </button>
                </div>

                <!-- Form Registrasi Pelanggan Baru -->
                <form method="POST" id="formRegister" class="login-form" style="<?php echo $activeView === 'register' ? '' : 'display:none;'; ?>">
                    <input type="hidden" name="auth_action" value="register">
                    <?php if ($pendingOAuth): ?>
                        <div class="otp-target-badge">
                            <strong>Akun <?php echo htmlspecialchars(ucfirst($pendingOAuth['provider'])); ?> belum terdaftar</strong><br>
                            Email <strong><?php echo htmlspecialchars($pendingOAuth['email']); ?></strong> terverifikasi. Lengkapi nomor WhatsApp, password, dan alamat untuk menyelesaikan pendaftaran.
                        </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="reg_nama">Nama Lengkap</label>
                        <input type="text" id="reg_nama" name="nama_customer" required placeholder="Nama pemilik anabul"
                               value="<?php echo htmlspecialchars($_POST['nama_customer'] ?? ($pendingOAuth['name'] ?? ($pendingRegister['nama_customer'] ?? ''))); ?>">
                    </div>
                    <div class="form-group">
                        <label for="reg_telepon">Nomor Telepon / WhatsApp</label>
                        <input type="text" id="reg_telepon" name="telepon" required autocomplete="tel" placeholder="08xxxxxxxxxx"
                               value="<?php echo htmlspecialchars($_POST['telepon'] ?? ($pendingRegister['telepon'] ?? '')); ?>">
                    </div>
                    <div class="form-group">
                        <label for="reg_email">Email (untuk verifikasi OTP &amp; pemulihan akun)</label>
                        <input type="email" id="reg_email" name="email" required autocomplete="email" placeholder="nama@email.com"
                               <?php echo !empty($pendingOAuth['email']) ? 'readonly style="background:#f1f5f9;color:#475569;"' : ''; ?>
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ($pendingOAuth['email'] ?? ($pendingRegister['email'] ?? ''))); ?>">
                    </div>
                    <div class="form-group">
                        <label for="reg_password">Password</label>
                        <input type="password" id="reg_password" name="password" minlength="6" required autocomplete="off" data-lpignore="true" placeholder="Minimal 6 karakter">
                    </div>
                    <div class="form-group">
                        <label for="reg_confirm_password">Konfirmasi Password</label>
                        <input type="password" id="reg_confirm_password" name="confirm_password" minlength="6" required autocomplete="off" data-lpignore="true" placeholder="Ulangi password Anda">
                    </div>
                    <div class="form-group">
                        <label for="reg_alamat">Alamat Domisili</label>
                        <textarea id="reg_alamat" name="alamat" rows="2" placeholder="Alamat rumah..."><?php echo htmlspecialchars($_POST['alamat'] ?? ($pendingRegister['alamat'] ?? '')); ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="bi bi-person-plus"></i> Daftar
                    </button>
                </form>

                <!-- Step 2 Pendaftaran: Verifikasi OTP Email -->
                <div id="panelVerifyRegisterOtp" style="<?php echo $activeView === 'verify_register_otp' ? '' : 'display:none;'; ?>">
                    <div class="otp-target-badge">
                        <strong>Verifikasi Email Pendaftaran</strong><br>
                        Masukkan kode <strong>OTP 6 digit</strong> yang dikirim ke <strong><?php echo htmlspecialchars(PasswordReset::maskEmail($pendingRegister['email'] ?? '-')); ?></strong> untuk mengaktifkan akun Anda.
                    </div>
                    <form method="POST" class="login-form">
                        <input type="hidden" name="auth_action" value="verify_register_otp">
                        <div class="form-group">
                            <label for="reg_otp_code">Kode OTP (6 Digit)</label>
                            <input type="text" id="reg_otp_code" name="reg_otp_code" class="otp-input"
                                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required
                                   autocomplete="one-time-code" placeholder="000000">
                        </div>
                        <button type="submit" class="btn btn-primary btn-full">
                            <i class="bi bi-shield-check"></i> Verifikasi OTP &amp; Aktifkan Akun
                        </button>
                    </form>
                    <div class="otp-actions-row">
                        <form method="POST" style="margin: 0;">
                            <input type="hidden" name="auth_action" value="resend_register_otp">
                            <button type="submit" class="auth-link-btn" style="margin: 0;">
                                <i class="bi bi-arrow-clockwise"></i> Kirim Ulang OTP
                            </button>
                        </form>
                        <button type="button" class="auth-link-btn" style="margin: 0; color: #64748b;" onclick="switchAuthView('register')">
                            &larr; Ubah Data Pendaftaran
                        </button>
                    </div>
                </div>

                <!-- Login / Daftar Cepat dengan Google atau Apple -->
                <div id="socialAuthBlock" style="<?php echo in_array($activeView, ['forgot', 'verify_otp', 'verify_register_otp'], true) ? 'display:none;' : ''; ?>">
                    <div class="social-divider"><span>atau lanjutkan dengan</span></div>
                    <div class="social-auth-grid">
                        <a href="oauth_login.php?provider=google" class="social-btn social-btn-google">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24z"/>
                                <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.14-1.57.38-2.29V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.98-3.09z"/>
                                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96z"/>
                            </svg>
                            <span>Google</span>
                        </a>
                        <a href="oauth_login.php?provider=apple" class="social-btn social-btn-apple">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M16.365 1.43c0 1.14-.493 2.27-1.177 3.08-.744.9-1.99 1.57-2.987 1.57-.12 0-.23-.02-.3-.03-.01-.06-.04-.22-.04-.39 0-1.15.572-2.27 1.206-2.98.804-.94 2.142-1.64 3.248-1.68.03.13.05.28.05.43zm4.565 15.71c-.03.07-.463 1.58-1.518 3.12-.945 1.34-1.94 2.71-3.43 2.71-1.517 0-1.9-.88-3.63-.88-1.698 0-2.302.91-3.67.91-1.377 0-2.332-1.26-3.428-2.8-1.287-1.82-2.323-4.63-2.323-7.28 0-4.28 2.797-6.55 5.552-6.55 1.448 0 2.675.95 3.6.95.865 0 2.222-1.01 3.902-1.01.613 0 2.886.06 4.374 2.19-.13.09-2.383 1.37-2.383 4.19 0 3.26 2.854 4.42 2.955 4.45z"/>
                            </svg>
                            <span>Apple</span>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="login-footer">
                <div style="display: flex; justify-content: center; align-items: center;">
                    <a href="index.php" style="color: #64748b; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
        function switchAuthView(view) {
            var tabsBar = document.getElementById('authTabsBar');
            var socialBlock = document.getElementById('socialAuthBlock');
            var formLogin = document.getElementById('formLogin');
            var formRegister = document.getElementById('formRegister');
            var formForgot = document.getElementById('formForgot');
            var panelVerify = document.getElementById('panelVerifyOtp');
            var panelVerifyReg = document.getElementById('panelVerifyRegisterOtp');
            var btnLogin = document.getElementById('tabLoginBtn');
            var btnRegister = document.getElementById('tabRegisterBtn');

            if (formLogin) formLogin.style.display = (view === 'login') ? 'block' : 'none';
            if (formRegister) formRegister.style.display = (view === 'register') ? 'block' : 'none';
            if (formForgot) formForgot.style.display = (view === 'forgot') ? 'block' : 'none';
            if (panelVerify) panelVerify.style.display = (view === 'verify_otp') ? 'block' : 'none';
            if (panelVerifyReg) panelVerifyReg.style.display = (view === 'verify_register_otp') ? 'block' : 'none';
            if (tabsBar) tabsBar.style.display = (view === 'login' || view === 'register') ? 'grid' : 'none';
            if (socialBlock) socialBlock.style.display = (view === 'login' || view === 'register') ? 'block' : 'none';

            if (btnLogin && btnRegister) {
                btnLogin.classList.toggle('active', view === 'login');
                btnRegister.classList.toggle('active', view === 'register');
            }
        }

        (function () {
            var el = document.getElementById('loginSpotlight');
            if (!el) return;
            el.addEventListener('mousemove', function (e) {
                var rect = el.getBoundingClientRect();
                el.style.setProperty('--mouse-x', (e.clientX - rect.left) + 'px');
                el.style.setProperty('--mouse-y', (e.clientY - rect.top) + 'px');
            });
        })();
    </script>
</body>
</html>
