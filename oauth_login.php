<?php
require_once 'config/config.php';
require_once 'classes/OAuthHelper.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}
if (isCustomerLoggedIn()) {
    header('Location: portal/index.php');
    exit();
}

$provider = strtolower(trim((string)($_GET['provider'] ?? '')));

if ($provider === 'google') {
    $cfg = OAuthHelper::getGoogleConfig();
    if (!$cfg['configured']) {
        $_SESSION['oauth_flash_error'] = 'Login dengan Google belum aktif. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env terlebih dahulu.';
        header('Location: login.php');
        exit();
    }

    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_provider'] = 'google';

    $params = [
        'client_id' => $cfg['client_id'],
        'redirect_uri' => $cfg['redirect_uri'],
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
    ];
    header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    exit();
}

if ($provider === 'apple') {
    $cfg = OAuthHelper::getAppleConfig();
    if (!$cfg['configured']) {
        $_SESSION['oauth_flash_error'] = 'Login dengan Apple belum aktif. Isi APPLE_CLIENT_ID, APPLE_TEAM_ID, APPLE_KEY_ID, dan APPLE_PRIVATE_KEY di file .env terlebih dahulu.';
        header('Location: login.php');
        exit();
    }

    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_provider'] = 'apple';

    $params = [
        'client_id' => $cfg['client_id'],
        'redirect_uri' => $cfg['redirect_uri'],
        'response_type' => 'code',
        'response_mode' => 'form_post',
        'scope' => 'name email',
        'state' => $state,
    ];
    header('Location: https://appleid.apple.com/auth/authorize?' . http_build_query($params));
    exit();
}

$_SESSION['oauth_flash_error'] = 'Penyedia login tidak dikenali.';
header('Location: login.php');
exit();
