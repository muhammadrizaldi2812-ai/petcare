<?php
require_once 'config/config.php';
require_once 'classes/OAuthHelper.php';

$provider = strtolower(trim((string)($_GET['provider'] ?? ($_SESSION['oauth_provider'] ?? ''))));
$code = $_POST['code'] ?? ($_GET['code'] ?? '');
$state = $_POST['state'] ?? ($_GET['state'] ?? '');
$oauthError = $_POST['error'] ?? ($_GET['error'] ?? '');

if ($oauthError !== '') {
    $_SESSION['oauth_flash_error'] = 'Login ' . ucfirst($provider ?: 'OAuth') . ' dibatalkan.';
    header('Location: login.php');
    exit();
}

$expectedState = $_SESSION['oauth_state'] ?? '';
unset($_SESSION['oauth_state'], $_SESSION['oauth_provider']);

if ($expectedState === '' || $state === '' || !hash_equals($expectedState, $state)) {
    $_SESSION['oauth_flash_error'] = 'Sesi verifikasi OAuth tidak valid atau kedaluwarsa. Silakan coba lagi.';
    header('Location: login.php');
    exit();
}

if ($code === '') {
    $_SESSION['oauth_flash_error'] = 'Kode otorisasi tidak diterima dari penyedia login.';
    header('Location: login.php');
    exit();
}

try {
    if ($provider === 'google') {
        $cfg = OAuthHelper::getGoogleConfig();
        $profile = OAuthHelper::exchangeGoogleCode($code, $cfg);
    } elseif ($provider === 'apple') {
        $cfg = OAuthHelper::getAppleConfig();
        $profile = OAuthHelper::exchangeAppleCode($code, $cfg, (string)($_POST['user'] ?? ''));
    } else {
        throw new RuntimeException('Penyedia OAuth tidak didukung.');
    }

    $database = new Database();
    $db = $database->getConnection();
    $redirectTarget = OAuthHelper::loginOrProvision($db, $profile);
    header('Location: ' . $redirectTarget);
    exit();
} catch (Throwable $e) {
    error_log('PetCare OAuth Error (' . $provider . '): ' . $e->getMessage());
    $_SESSION['oauth_flash_error'] = 'Gagal masuk dengan ' . ucfirst($provider) . ': ' . $e->getMessage();
    header('Location: login.php');
    exit();
}
