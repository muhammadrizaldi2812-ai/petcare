<?php
// Script instalasi database untuk PetCare POS & Hotel Management System
$remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '';
$isLocalhost = in_array($remoteAddr, ['127.0.0.1', '::1', 'localhost'], true);
$allowInstall = strtolower((string)(getenv('ALLOW_INSTALL') ?: '')) === 'true';

if (!$isLocalhost && !$allowInstall) {
    http_response_code(403);
    exit('Akses instalasi dinonaktifkan di mode produksi. Set environment ALLOW_INSTALL=true sementara jika ingin menjalankan setup awal.');
}

error_reporting($isLocalhost ? E_ALL : 0);
ini_set('display_errors', $isLocalhost ? '1' : '0');

echo "<!DOCTYPE html>
<html lang='id'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Instalasi Database - PetCare</title>
    <link rel='preconnect' href='https://fonts.googleapis.com'>
    <link rel='preconnect' href='https://fonts.gstatic.com' crossorigin>
    <link href='https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap' rel='stylesheet'>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background:
                radial-gradient(600px circle at 50% 0%, rgba(2, 132, 199, 0.12), transparent 60%),
                linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            color: #0f172a;
            padding: 48px 20px;
            -webkit-font-smoothing: antialiased;
        }
        .card {
            max-width: 640px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(14px);
            padding: 36px 32px;
            border-radius: 22px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 24px 48px -18px rgba(15, 23, 42, 0.1);
        }
        h1 { color: #0f172a; margin-top: 0; font-size: 24px; font-weight: 800; letter-spacing: -0.025em; }
        .log-item { padding: 10px 14px; margin-bottom: 10px; border-radius: 12px; font-size: 14px; border: 1px solid transparent; }
        .success { background: #ecfdf5; color: #065f46; border-color: #a7f3d0; }
        .warning { background: #fffbeb; color: #92400e; border-color: #fde68a; }
        .error { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #ffffff;
            padding: 12px 22px;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            margin-top: 15px;
            box-shadow: 0 8px 20px -4px rgba(2, 132, 199, 0.45);
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }
        .btn:hover { transform: translateY(-1px); box-shadow: 0 12px 26px -4px rgba(2, 132, 199, 0.55); }
        ul { padding-left: 20px; font-size: 14px; color: #334155; }
        code { background: #f1f5f9; padding: 2px 6px; border-radius: 6px; font-size: 13px; color: #0369a1; }
    </style>
</head>
<body>
<div class='card'>";

echo "<h1>Instalasi Database - PetCare System</h1>";

// Gunakan variabel MYSQL* dari Railway, dengan fallback untuk Laragon lokal.
$host = getenv('MYSQLHOST') ?: (getenv('DB_HOST') ?: 'localhost');
$port = getenv('MYSQLPORT') ?: (getenv('DB_PORT') ?: '3306');
$db_name = getenv('MYSQLDATABASE') ?: (getenv('DB_DATABASE') ?: 'petcare_db');
$username = getenv('MYSQLUSER') ?: (getenv('DB_USERNAME') ?: 'root');
$password = getenv('MYSQLPASSWORD') ?: (getenv('DB_PASSWORD') ?: '');
$isRemoteDatabase = getenv('MYSQLHOST') !== false || getenv('DB_HOST') !== false;

try {
    // Koneksi tanpa database
    $pdo = new PDO("mysql:host=$host;port=$port", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<div class='log-item success'>[OK] Koneksi ke MySQL Server berhasil!</div>";
    
    // Railway memberi user akses ke database yang sudah dibuat; user lokal boleh membuatnya.
    if (!$isRemoteDatabase) {
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
    echo "<div class='log-item success'>[OK] Database '$db_name' siap digunakan!</div>";
    
    // Pilih database
    $pdo->exec("USE `$db_name`");
    
    // Baca dan eksekusi schema SQL
    $schema_file = __DIR__ . '/database/petcare_schema.sql';
    if (!file_exists($schema_file)) {
        throw new Exception("File schema tidak ditemukan di: $schema_file");
    }
    
    $schema = file_get_contents($schema_file);
    // Schema file may use Windows CRLF; normalize before splitting statements.
    $schema = str_replace(["\r\n", "\r"], "\n", $schema);
    
    // Split per statement dengan regex semi-colon di akhir baris
    $statements = array_filter(array_map('trim', explode(";\n", $schema)));
    
    foreach ($statements as $statement) {
        $stmt = trim($statement);
        if (!empty($stmt)) {
            try {
                $pdo->exec($stmt);
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'already exists') === false) {
                    echo "<div class='log-item warning'>[WARN] Warning: " . htmlspecialchars($e->getMessage()) . "</div>";
                }
            }
        }
    }

    // Upgrade database lama untuk mengaitkan pembayaran POS dengan checkout inap.
    $stayColumnCheck = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                                      WHERE TABLE_SCHEMA = DATABASE()
                                        AND TABLE_NAME = 'reservasi_inap'
                                        AND COLUMN_NAME = 'id_penjualan'");
    $stayColumnCheck->execute();
    if (!(int)$stayColumnCheck->fetchColumn()) {
        $pdo->exec("ALTER TABLE reservasi_inap
                    ADD COLUMN id_penjualan INT NULL,
                    ADD CONSTRAINT fk_reservasi_inap_penjualan
                    FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE SET NULL");
    }
    $pdo->exec("ALTER TABLE reservasi_inap
                MODIFY status_inap ENUM('Booking', 'Check-In', 'Menunggu_Pembayaran', 'Selesai', 'Batal')
                NOT NULL DEFAULT 'Check-In'");
    
    echo "<div class='log-item success'>[OK] Seluruh tabel dan data awal PetCare berhasil diimpor!</div>";
    
    // Validasi instalasi
    $test_pdo = new PDO("mysql:host=$host;port=$port;dbname=$db_name;charset=utf8mb4", $username, $password);
    $test_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $userCount = $test_pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $cageCount = $test_pdo->query("SELECT COUNT(*) FROM kandang")->fetchColumn();
    $itemCount = $test_pdo->query("SELECT COUNT(*) FROM barang")->fetchColumn();
    
    echo "<div class='log-item success'>
            <strong>Data Terverifikasi:</strong><br>
            • User Staff: $userCount akun<br>
            • Fasilitas Kandang: $cageCount unit<br>
            • Produk / Item kamar: $itemCount item
          </div>";
    
    echo "<h3>Instalasi Sukses!</h3>";
    echo "<p><strong>Akun Staf Internal (Password: <code>password</code>):</strong></p>";
    echo "<ul>
            <li><strong>Admin:</strong> <code>admin</code></li>
            <li><strong>Kasir:</strong> <code>kasir1</code></li>
          </ul>";
    echo "<p><strong>Akun Portal Mandiri Pelanggan (Password: <code>password</code>):</strong></p>";
    echo "<ul>
            <li><strong>Pelanggan 1:</strong> <code>081234567890</code> (Ahmad Fauzi)</li>
            <li><strong>Pelanggan 2:</strong> <code>085678901234</code> (Jessica Tan)</li>
          </ul>";
          
    echo "<div style='display: flex; gap: 10px; margin-top: 20px;'>
            <a href='login.php' class='btn'>Masuk ke PetCare POS (Staf)</a>
            <a href='portal/index.php' class='btn' style='background: #10b981;'>Buka Portal Pelanggan</a>
          </div>";
    
} catch (Exception $e) {
    echo "<div class='log-item error'>[ERROR] Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    echo "<p><strong>Troubleshooting:</strong></p>";
    echo "<ul>
            <li>Pastikan Laragon MySQL service sudah dijalankan (Status: Started)</li>
            <li>Periksa user dan password database di Laragon (default: root / tanpa password)</li>
          </ul>";
}

echo "</div></body></html>";
?>
