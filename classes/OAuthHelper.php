<?php

class OAuthHelper {
    public static function getGoogleConfig() {
        $clientId = trim((string)(getenv('GOOGLE_CLIENT_ID') ?: ''));
        $clientSecret = trim((string)(getenv('GOOGLE_CLIENT_SECRET') ?: ''));
        $redirectUri = trim((string)(getenv('GOOGLE_REDIRECT_URI') ?: (rtrim(BASE_URL, '/') . '/oauth_callback.php?provider=google')));

        return [
            'configured' => ($clientId !== '' && $clientSecret !== '' && stripos($clientId, 'ISI_') !== 0),
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    public static function getAppleConfig() {
        $clientId = trim((string)(getenv('APPLE_CLIENT_ID') ?: ''));
        $teamId = trim((string)(getenv('APPLE_TEAM_ID') ?: ''));
        $keyId = trim((string)(getenv('APPLE_KEY_ID') ?: ''));
        $privateKey = trim((string)(getenv('APPLE_PRIVATE_KEY') ?: ''));
        $privateKeyPath = trim((string)(getenv('APPLE_PRIVATE_KEY_PATH') ?: ''));
        if ($privateKey === '' && $privateKeyPath !== '' && is_file($privateKeyPath)) {
            $privateKey = trim((string)file_get_contents($privateKeyPath));
        }
        $privateKey = str_replace('\n', "\n", $privateKey);
        $redirectUri = trim((string)(getenv('APPLE_REDIRECT_URI') ?: (rtrim(BASE_URL, '/') . '/oauth_callback.php?provider=apple')));

        return [
            'configured' => ($clientId !== '' && $teamId !== '' && $keyId !== '' && $privateKey !== '' && stripos($clientId, 'ISI_') !== 0),
            'client_id' => $clientId,
            'team_id' => $teamId,
            'key_id' => $keyId,
            'private_key' => $privateKey,
            'redirect_uri' => $redirectUri,
        ];
    }

    public static function ensureSchema($db) {
        $columns = [
            "ALTER TABLE customer ADD COLUMN email VARCHAR(150) NULL",
            "ALTER TABLE customer ADD COLUMN oauth_provider VARCHAR(30) NULL",
            "ALTER TABLE customer ADD COLUMN oauth_subject VARCHAR(191) NULL",
        ];
        foreach ($columns as $sql) {
            try {
                $db->exec($sql);
            } catch (PDOException $e) {
                if (strpos(strtolower($e->getMessage()), 'duplicate column') === false) {
                    throw $e;
                }
            }
        }
    }

    public static function exchangeGoogleCode($code, array $cfg) {
        $tokenResp = self::httpPost('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $cfg['client_id'],
            'client_secret' => $cfg['client_secret'],
            'redirect_uri' => $cfg['redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        if (empty($tokenResp['access_token'])) {
            $err = $tokenResp['error_description'] ?? ($tokenResp['error'] ?? 'Gagal menukar kode otorisasi Google.');
            throw new RuntimeException($err);
        }

        $userInfo = self::httpGet('https://www.googleapis.com/oauth2/v3/userinfo', [
            'Authorization: Bearer ' . $tokenResp['access_token'],
        ]);

        $email = strtolower(trim((string)($userInfo['email'] ?? '')));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Akun Google tidak memberikan alamat email yang valid.');
        }

        return [
            'provider' => 'google',
            'subject' => (string)($userInfo['sub'] ?? ''),
            'email' => $email,
            'name' => trim((string)($userInfo['name'] ?? explode('@', $email)[0])),
        ];
    }

    public static function exchangeAppleCode($code, array $cfg, $postedUserJson = '') {
        $clientSecret = self::buildAppleClientSecret($cfg);
        $tokenResp = self::httpPost('https://appleid.apple.com/auth/token', [
            'client_id' => $cfg['client_id'],
            'client_secret' => $clientSecret,
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $cfg['redirect_uri'],
        ]);

        if (empty($tokenResp['id_token'])) {
            $err = $tokenResp['error_description'] ?? ($tokenResp['error'] ?? 'Gagal memverifikasi login Apple.');
            throw new RuntimeException($err);
        }

        $claims = self::decodeJwtPayload($tokenResp['id_token']);
        $email = strtolower(trim((string)($claims['email'] ?? '')));
        $subject = (string)($claims['sub'] ?? '');

        $name = '';
        if ($postedUserJson !== '') {
            $u = json_decode($postedUserJson, true);
            if (is_array($u) && !empty($u['name'])) {
                $first = trim((string)($u['name']['firstName'] ?? ''));
                $last = trim((string)($u['name']['lastName'] ?? ''));
                $name = trim($first . ' ' . $last);
            }
        }
        if ($name === '' && $email !== '') {
            $name = explode('@', $email)[0];
        }
        if ($name === '') {
            $name = 'Pengguna Apple';
        }

        if ($email === '' && $subject === '') {
            throw new RuntimeException('Data identitas Apple tidak lengkap.');
        }

        return [
            'provider' => 'apple',
            'subject' => $subject,
            'email' => $email,
            'name' => $name,
        ];
    }

    /**
     * Login otomatis berdasarkan hasil OAuth:
     * 1) Cocok dengan staf (users.email) -> dashboard.php
     * 2) Cocok dengan pelanggan (customer.oauth_subject atau customer.email) -> portal/index.php
     * 3) Belum terdaftar -> auto-daftar sebagai pelanggan baru -> portal/index.php
     */
    public static function loginOrProvision($db, array $profile) {
        self::ensureSchema($db);

        $email = strtolower(trim((string)($profile['email'] ?? '')));
        $provider = (string)($profile['provider'] ?? '');
        $subject = (string)($profile['subject'] ?? '');
        $name = trim((string)($profile['name'] ?? 'Pengguna'));

        // 1. Cek staf internal (Admin / Kasir) berdasarkan email
        if ($email !== '') {
            $stmt = $db->prepare(
                "SELECT id_user, username, nama, role
                 FROM users
                 WHERE LOWER(email) = :email AND role IN ('admin', 'kasir')
                 LIMIT 1"
            );
            $stmt->execute([':email' => $email]);
            $staff = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($staff) {
                session_regenerate_id(true);
                unset($_SESSION['customer_id'], $_SESSION['customer_nama'], $_SESSION['customer_telepon']);
                $_SESSION['user_id'] = $staff['id_user'];
                $_SESSION['username'] = $staff['username'];
                $_SESSION['nama_lengkap'] = $staff['nama'];
                $_SESSION['user_role'] = $staff['role'];
                return 'dashboard.php';
            }
        }

        // 2. Cek pelanggan berdasarkan oauth_subject atau email
        $cust = null;
        if ($provider !== '' && $subject !== '') {
            $stmt = $db->prepare(
                "SELECT * FROM customer
                 WHERE oauth_provider = :provider AND oauth_subject = :subject AND is_active = 1
                 LIMIT 1"
            );
            $stmt->execute([':provider' => $provider, ':subject' => $subject]);
            $cust = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        if (!$cust && $email !== '') {
            $stmt = $db->prepare(
                "SELECT * FROM customer
                 WHERE LOWER(email) = :email AND is_active = 1
                 LIMIT 1"
            );
            $stmt->execute([':email' => $email]);
            $cust = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

            if ($cust && $provider !== '' && $subject !== '' && empty($cust['oauth_subject'])) {
                $db->prepare("UPDATE customer SET oauth_provider = :p, oauth_subject = :s WHERE id_customer = :id")
                    ->execute([':p' => $provider, ':s' => $subject, ':id' => $cust['id_customer']]);
            }
        }

        // 3. Jika belum terdaftar, simpan data OAuth sementara dan arahkan ke form Daftar untuk melengkapi data & password
        if (!$cust) {
            $_SESSION['oauth_pending_signup'] = [
                'provider' => $provider,
                'subject' => $subject,
                'email' => $email,
                'name' => $name,
            ];
            return 'login.php?tab=register&oauth=1';
        }

        session_regenerate_id(true);
        unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['nama_lengkap'], $_SESSION['user_role'], $_SESSION['oauth_pending_signup']);
        $_SESSION['customer_id'] = $cust['id_customer'];
        $_SESSION['customer_nama'] = $cust['nama_customer'];
        $_SESSION['customer_telepon'] = $cust['telepon'];

        return 'portal/index.php';
    }

    private static function buildAppleClientSecret(array $cfg) {
        $now = time();
        $header = self::base64UrlEncode(json_encode(['alg' => 'ES256', 'kid' => $cfg['key_id'], 'typ' => 'JWT']));
        $payload = self::base64UrlEncode(json_encode([
            'iss' => $cfg['team_id'],
            'iat' => $now,
            'exp' => $now + 300,
            'aud' => 'https://appleid.apple.com',
            'sub' => $cfg['client_id'],
        ]));

        $signingInput = $header . '.' . $payload;
        $key = openssl_pkey_get_private($cfg['private_key']);
        if (!$key) {
            throw new RuntimeException('APPLE_PRIVATE_KEY tidak valid.');
        }
        $derSignature = '';
        if (!openssl_sign($signingInput, $derSignature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Gagal menandatangani token Apple.');
        }

        $rawSig = self::derToJose($derSignature, 64);
        return $signingInput . '.' . self::base64UrlEncode($rawSig);
    }

    private static function derToJose($der, $keyLength) {
        $pos = 0;
        if (ord($der[$pos++]) !== 0x30) {
            return $der;
        }
        $len = ord($der[$pos++]);
        if ($len & 0x80) {
            $pos += ($len & 0x7f);
        }
        if (ord($der[$pos++]) !== 0x02) {
            return $der;
        }
        $rLen = ord($der[$pos++]);
        $r = substr($der, $pos, $rLen);
        $pos += $rLen;
        if (ord($der[$pos++]) !== 0x02) {
            return $der;
        }
        $sLen = ord($der[$pos++]);
        $s = substr($der, $pos, $sLen);

        $partLen = (int)($keyLength / 2);
        $r = str_pad(ltrim($r, "\x00"), $partLen, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), $partLen, "\x00", STR_PAD_LEFT);
        return $r . $s;
    }

    private static function decodeJwtPayload($jwt) {
        $parts = explode('.', (string)$jwt);
        if (count($parts) < 2) {
            return [];
        }
        $json = base64_decode(strtr($parts[1], '-_', '+/'));
        $decoded = json_decode((string)$json, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function base64UrlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function applyCurlSsl($ch) {
        $candidates = [
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
            'C:/laragon/etc/ssl/cacert.pem',
            'C:\\laragon\\etc\\ssl\\cacert.pem',
            '/etc/ssl/certs/ca-certificates.crt',
        ];
        foreach ($candidates as $path) {
            if ($path && is_file($path)) {
                curl_setopt($ch, CURLOPT_CAINFO, $path);
                return;
            }
        }
    }

    private static function httpPost($url, array $fields) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_POSTFIELDS => http_build_query($fields),
        ]);
        self::applyCurlSsl($ch);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            throw new RuntimeException('Koneksi OAuth gagal: ' . $err);
        }
        return json_decode((string)$resp, true) ?: [];
    }

    private static function httpGet($url, array $headers = []) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => $headers,
        ]);
        self::applyCurlSsl($ch);
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err) {
            throw new RuntimeException('Koneksi OAuth gagal: ' . $err);
        }
        return json_decode((string)$resp, true) ?: [];
    }
}
