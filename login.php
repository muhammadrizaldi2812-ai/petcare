<?php
require_once 'config/config.php';

// Jika sudah login staf, redirect ke dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        $database = new Database();
        $db = $database->getConnection();
        
        $user = new User($db);
        
        if ($user->login($username, $password)) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user->id;
            $_SESSION['username'] = $user->username;
            $_SESSION['nama_lengkap'] = $user->nama;
            $_SESSION['user_role'] = $user->role;
            
            header('Location: dashboard.php');
            exit();
        } else {
            $error_message = 'Username atau password salah!';
        }
    } else {
        $error_message = 'Username dan password harus diisi!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Staf - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
</head>
<body class="login-page" id="loginSpotlight">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-pill">
                    <span class="login-pill-dot"></span>
                    <span>Sistem Kasir &amp; Staf (POS)</span>
                </div>
                <div>
                    <div style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, var(--color-primary, #0284c7) 0%, var(--color-primary-dark, #0369a1) 100%); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.45); margin-bottom: 10px;" aria-hidden="true">
                        <svg style="width: 26px; height: 26px; stroke: currentColor; stroke-width: 1.9; fill: none; stroke-linecap: round; stroke-linejoin: round;" viewBox="0 0 24 24">
                            <circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle>
                            <path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path>
                        </svg>
                    </div>
                </div>
                <h1><?php echo htmlspecialchars(APP_NAME); ?></h1>
                <p>Masuk ke portal operasional staf internal</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <?php echo $error_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="form-group">
                    <label for="username">Username Staf</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : 'admin'; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required value="password">
                </div>

                <button type="submit" class="btn btn-primary btn-full">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk ke Sistem
                </button>
            </form>

            <div class="login-footer">
                <p><strong>Akun Demo Staf Internal (Password: <code>password</code>):</strong></p>
                <p>• Admin: <code>admin</code></p>
                <p>• Kasir: <code>kasir1</code></p>

                <div style="margin-top: 15px; padding-top: 12px; border-top: 1px dashed #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <a href="index.php" style="color: #64748b; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;">
                        &larr; Beranda
                    </a>
                    <a href="portal/index.php" style="color: var(--color-primary, #0284c7); font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="bi bi-globe2"></i> Portal Pelanggan &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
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
