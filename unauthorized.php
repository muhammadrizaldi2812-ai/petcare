<?php require_once 'config/config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - <?php echo htmlspecialchars(APP_NAME); ?></title>
    <?php require_once 'head_inc.php'; ?>
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div style="width: 52px; height: 52px; border-radius: 14px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: #ffffff; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; box-shadow: 0 8px 20px -4px rgba(239, 68, 68, 0.45); margin-bottom: 10px;">
                    <i class="bi bi-shield-exclamation"></i>
                </div>
                <h1>Akses Ditolak</h1>
                <p>Anda tidak memiliki hak akses untuk halaman ini</p>
            </div>

            <div class="alert alert-error">
                <strong>Error 403:</strong> Akses ditolak. Silakan hubungi administrator untuk mendapatkan akses yang sesuai.
            </div>

            <div class="form-group">
                <a href="dashboard.php" class="btn btn-primary btn-full">Kembali ke Dashboard</a>
            </div>

            <div class="form-group">
                <a href="logout.php" class="btn btn-secondary btn-full">Logout</a>
            </div>
        </div>
    </div>
</body>
</html>
