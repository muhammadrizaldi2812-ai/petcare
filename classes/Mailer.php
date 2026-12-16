<?php

class Mailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $fromEmail;
    private $fromName;
    private $resendApiKey;
    private $db;

    public function __construct($db = null) {
        $this->db = $db;
        $settings = [];
        if ($db) {
            try {
                require_once dirname(__DIR__) . '/models/Pengaturan.php';
                $pengaturan = new Pengaturan($db);
                $settings = $pengaturan->getAll();
            } catch (Throwable $e) {
                $settings = [];
            }
        }

        $this->resendApiKey = trim((string)(getenv('RESEND_API_KEY') ?: ''));
        $this->host = trim((string)((getenv('SMTP_HOST') ?: '') ?: ($settings['smtp_host'] ?? '')));
        $this->port = (int)((getenv('SMTP_PORT') ?: '') ?: ($settings['smtp_port'] ?? 587));
        $this->username = trim((string)((getenv('SMTP_USER') ?: '') ?: ($settings['smtp_username'] ?? '')));
        $this->password = (string)((getenv('SMTP_PASS') ?: '') ?: ($settings['smtp_password'] ?? ''));
        $this->encryption = strtolower(trim((string)((getenv('SMTP_ENCRYPTION') ?: '') ?: ($settings['smtp_encryption'] ?? 'tls'))));
        $this->fromEmail = trim((string)((getenv('SMTP_FROM_EMAIL') ?: (getenv('PETCARE_FROM_EMAIL') ?: '')) ?: ($settings['smtp_from_email'] ?? ($this->username ?: 'noreply@petcare.local'))));
        $this->fromName = trim((string)((getenv('SMTP_FROM_NAME') ?: (getenv('PETCARE_FROM_NAME') ?: '')) ?: ($settings['nama_toko'] ?? 'PetCare')));
    }

    public function isLocalEnvironment() {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_replace('/:\d+$/', '', $host);
        return in_array($host, ['localhost', '127.0.0.1', '::1'], true) || substr($host, -5) === '.test';
    }

    public function isSmtpConfigured() {
        if ($this->host === '' || $this->port <= 0) {
            return false;
        }
        if (stripos($this->username, 'ISI_') === 0 || stripos($this->password, 'ISI_') === 0) {
            return false;
        }
        return true;
    }

    /**
     * Kirim email OTP reset password secara nyata via SMTP.
     *
     * @return array{sent:bool, driver:string, error:?string}
     */
    public function sendOtpEmail($toEmail, $recipientName, $otpCode, $expiresMinutes = 10) {
        $safeName = htmlspecialchars($recipientName ?: 'Pengguna', ENT_QUOTES, 'UTF-8');
        $safeApp = htmlspecialchars($this->fromName ?: 'PetCare', ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');
        $subject = "Kode OTP Reset Password - {$this->fromName}";

        $htmlBody = '<!DOCTYPE html><html lang="id"><body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;">'
            . '<h2 style="margin:0 0 8px;font-size:20px;color:#0284c7;">' . $safeApp . '</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;color:#475569;">Halo <strong>' . $safeName . '</strong>,</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">Kami menerima permintaan reset password untuk akun Anda. Gunakan kode OTP berikut untuk melanjutkan:</p>'
            . '<div style="text-align:center;margin:20px 0;padding:18px;background:#f0f9ff;border:1px dashed #0284c7;border-radius:12px;">'
            . '<div style="font-size:32px;font-weight:800;letter-spacing:10px;color:#0369a1;font-family:\'Courier New\',monospace;">' . $safeOtp . '</div>'
            . '<div style="margin-top:8px;font-size:12px;color:#64748b;">Berlaku selama ' . (int)$expiresMinutes . ' menit</div>'
            . '</div>'
            . '<p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">Jangan bagikan kode OTP ini kepada siapa pun. Jika Anda tidak merasa meminta reset password, abaikan email ini.</p>'
            . '</div></body></html>';

        $plainBody = "Halo {$recipientName},\n\n"
            . "Kode OTP reset password {$this->fromName} Anda adalah: {$otpCode}\n"
            . "Kode ini berlaku selama {$expiresMinutes} menit.\n\n"
            . "Jangan bagikan kode ini kepada siapa pun.";

        return $this->dispatchEmail($toEmail, $subject, $htmlBody, $plainBody, $otpCode);
    }

    /**
     * Kirim email OTP verifikasi pendaftaran akun baru.
     *
     * @return array{sent:bool, driver:string, error:?string}
     */
    public function sendRegistrationOtpEmail($toEmail, $recipientName, $otpCode, $expiresMinutes = 10) {
        $safeName = htmlspecialchars($recipientName ?: 'Pelanggan', ENT_QUOTES, 'UTF-8');
        $safeApp = htmlspecialchars($this->fromName ?: 'PetCare', ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otpCode, ENT_QUOTES, 'UTF-8');
        $subject = "Kode OTP Verifikasi Pendaftaran - {$this->fromName}";

        $htmlBody = '<!DOCTYPE html><html lang="id"><body style="margin:0;padding:24px;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<div style="max-width:480px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;">'
            . '<h2 style="margin:0 0 8px;font-size:20px;color:#0284c7;">' . $safeApp . '</h2>'
            . '<p style="margin:0 0 16px;font-size:14px;color:#475569;">Halo <strong>' . $safeName . '</strong>,</p>'
            . '<p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#334155;">Terima kasih telah mendaftar di ' . $safeApp . '. Masukkan kode OTP berikut untuk memverifikasi email dan mengaktifkan akun Anda:</p>'
            . '<div style="text-align:center;margin:20px 0;padding:18px;background:#f0f9ff;border:1px dashed #0284c7;border-radius:12px;">'
            . '<div style="font-size:32px;font-weight:800;letter-spacing:10px;color:#0369a1;font-family:\'Courier New\',monospace;">' . $safeOtp . '</div>'
            . '<div style="margin-top:8px;font-size:12px;color:#64748b;">Berlaku selama ' . (int)$expiresMinutes . ' menit</div>'
            . '</div>'
            . '<p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">Jangan bagikan kode OTP ini kepada siapa pun. Jika Anda tidak merasa mendaftar, abaikan email ini.</p>'
            . '</div></body></html>';

        $plainBody = "Halo {$recipientName},\n\n"
            . "Kode OTP verifikasi pendaftaran akun {$this->fromName} Anda adalah: {$otpCode}\n"
            . "Kode ini berlaku selama {$expiresMinutes} menit.\n\n"
            . "Jangan bagikan kode ini kepada siapa pun.";

        return $this->dispatchEmail($toEmail, $subject, $htmlBody, $plainBody, $otpCode);
    }

    private function dispatchEmail($toEmail, $subject, $htmlBody, $plainBody, $otpCode = null) {

        // 1. Kirim via Resend API jika RESEND_API_KEY tersedia di .env / environment
        if ($this->resendApiKey !== '') {
            return $this->sendViaResend($toEmail, $subject, $htmlBody, $plainBody);
        }

        // 2. Kirim via SMTP jika dikonfigurasi di .env / Pengaturan
        if ($this->isSmtpConfigured()) {
            $smtpResult = $this->sendViaSmtp($toEmail, $subject, $htmlBody, $plainBody);
            if ($smtpResult['sent']) {
                return $smtpResult;
            }
            error_log('PetCare SMTP Error: ' . ($smtpResult['error'] ?? 'Unknown error'));
            return $smtpResult;
        }

        // 3. Mode lokal (localhost/Laragon tanpa SMTP): simpan email OTP ke tabel database email_outbox agar langsung bisa diuji
        if ($this->isLocalEnvironment()) {
            $this->saveToLocalOutbox($toEmail, $subject, $plainBody, $otpCode);
            return ['sent' => true, 'driver' => 'local_db', 'error' => null];
        }

        error_log('PetCare Mailer: RESEND_API_KEY atau SMTP_HOST belum diatur di environment.');
        return [
            'sent' => false,
            'driver' => 'none',
            'error' => 'Layanan pengiriman email OTP belum terhubung ke server email (.env). Silakan hubungi pengelola.'
        ];
    }

    private function saveToLocalOutbox($toEmail, $subject, $bodyText, $otpCode) {
        if (!$this->db) {
            return;
        }
        try {
            $this->db->exec("CREATE TABLE IF NOT EXISTS email_outbox (
                id_outbox INT AUTO_INCREMENT PRIMARY KEY,
                to_email VARCHAR(150) NOT NULL,
                subject VARCHAR(200) NOT NULL,
                otp_code VARCHAR(10) NULL,
                body TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_outbox_email (to_email, created_at)
            ) ENGINE=InnoDB");

            $stmt = $this->db->prepare(
                "INSERT INTO email_outbox (to_email, subject, otp_code, body)
                 VALUES (:to_email, :subject, :otp_code, :body)"
            );
            $stmt->execute([
                ':to_email' => $toEmail,
                ':subject' => $subject,
                ':otp_code' => $otpCode,
                ':body' => $bodyText,
            ]);
        } catch (Throwable $e) {
            error_log('PetCare Local Outbox Error: ' . $e->getMessage());
        }
    }

    private function sendViaResend($toEmail, $subject, $htmlBody, $plainBody) {
        $fromAddress = filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) ? $this->fromEmail : 'onboarding@resend.dev';
        $payload = json_encode([
            'from' => "{$this->fromName} <{$fromAddress}>",
            'to' => [$toEmail],
            'subject' => $subject,
            'html' => $htmlBody,
            'text' => $plainBody,
        ]);

        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->resendApiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            return ['sent' => false, 'driver' => 'resend', 'error' => 'Gagal menghubungi server email: ' . $curlErr];
        }
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['sent' => true, 'driver' => 'resend', 'error' => null];
        }
        $decoded = json_decode((string)$response, true);
        $msg = $decoded['message'] ?? ('HTTP ' . $httpCode);
        return ['sent' => false, 'driver' => 'resend', 'error' => 'Gagal mengirim email OTP: ' . $msg];
    }

    private function sendViaSmtp($toEmail, $subject, $htmlBody, $plainBody) {
        $timeout = 15;
        $remote = ($this->encryption === 'ssl' ? 'ssl://' : '') . $this->host . ':' . $this->port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ]
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            return ['sent' => false, 'driver' => 'smtp', 'error' => "Koneksi SMTP gagal ({$errno}): {$errstr}"];
        }

        stream_set_timeout($socket, $timeout);

        try {
            $this->expectResponse($socket, [220]);
            $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
            $this->sendCommand($socket, "EHLO {$ehloHost}", [250]);

            if ($this->encryption === 'tls') {
                $this->sendCommand($socket, 'STARTTLS', [220]);
                $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if (!$cryptoOk) {
                    throw new RuntimeException('Gagal mengaktifkan enkripsi STARTTLS.');
                }
                $this->sendCommand($socket, "EHLO {$ehloHost}", [250]);
            }

            if ($this->username !== '') {
                $this->sendCommand($socket, 'AUTH LOGIN', [334]);
                $this->sendCommand($socket, base64_encode($this->username), [334]);
                $this->sendCommand($socket, base64_encode($this->password), [235]);
            }

            $fromAddress = filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL) ? $this->fromEmail : $this->username;
            $this->sendCommand($socket, "MAIL FROM:<{$fromAddress}>", [250]);
            $this->sendCommand($socket, "RCPT TO:<{$toEmail}>", [250, 251]);
            $this->sendCommand($socket, 'DATA', [354]);

            $boundary = 'b_' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->encodeHeader($this->fromName) . " <{$fromAddress}>",
                'To: <' . $toEmail . '>',
                'Subject: ' . $this->encodeHeader($subject),
                'MIME-Version: 1.0',
                'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
            ];

            $body = implode("\r\n", $headers) . "\r\n\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($plainBody)) . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody)) . "\r\n"
                . "--{$boundary}--\r\n";

            // Escape leading dots per RFC 5321
            $body = preg_replace('/^\./m', '..', $body);
            fwrite($socket, $body . "\r\n.\r\n");
            $this->expectResponse($socket, [250]);

            $this->sendCommand($socket, 'QUIT', [221]);
            fclose($socket);

            return ['sent' => true, 'driver' => 'smtp', 'error' => null];
        } catch (Throwable $e) {
            if (is_resource($socket)) {
                @fclose($socket);
            }
            return ['sent' => false, 'driver' => 'smtp', 'error' => $e->getMessage()];
        }
    }

    private function sendCommand($socket, $command, array $expectedCodes) {
        fwrite($socket, $command . "\r\n");
        return $this->expectResponse($socket, $expectedCodes);
    }

    private function expectResponse($socket, array $expectedCodes) {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException("SMTP response tidak sesuai ({$code}): " . trim($response));
        }
        return $response;
    }

    private function encodeHeader($text) {
        return '=?UTF-8?B?' . base64_encode((string)$text) . '?=';
    }
}
