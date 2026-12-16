<?php

class PasswordReset {
    private $conn;
    const OTP_EXPIRY_MINUTES = 10;
    const MAX_ATTEMPTS = 5;

    public function __construct($db) {
        $this->conn = $db;
    }

    public static function ensureSchema($db) {
        foreach (['customer', 'users'] as $table) {
            try {
                $db->exec("ALTER TABLE {$table} ADD COLUMN email VARCHAR(150) NULL");
            } catch (PDOException $e) {
                if (strpos(strtolower($e->getMessage()), 'duplicate column') === false) {
                    throw $e;
                }
            }
        }

        $db->exec("CREATE TABLE IF NOT EXISTS password_reset_otps (
            id_otp INT AUTO_INCREMENT PRIMARY KEY,
            account_type ENUM('user', 'customer') NOT NULL,
            account_id INT NOT NULL,
            email VARCHAR(150) NOT NULL,
            otp_hash CHAR(64) NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_otp_lookup (account_type, account_id, expires_at),
            INDEX idx_otp_email (email, expires_at)
        ) ENGINE=InnoDB");
    }

    /**
     * Cari akun (Staf atau Pelanggan) berdasarkan email, username, atau nomor telepon.
     *
     * @return array{account_type:string, account_id:int, name:string, email:string}|null
     */
    public function findAccount($identifier) {
        $identifier = trim((string)$identifier);
        if ($identifier === '') {
            return null;
        }
        $lower = strtolower($identifier);

        // 1. Cari di tabel customer (email atau telepon)
        $stmt = $this->conn->prepare(
            "SELECT id_customer, nama_customer, email
             FROM customer
             WHERE is_active = 1
               AND email IS NOT NULL AND email <> ''
               AND (LOWER(email) = :email OR telepon = :telepon)
             LIMIT 1"
        );
        $stmt->execute([':email' => $lower, ':telepon' => $identifier]);
        $cust = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($cust) {
            return [
                'account_type' => 'customer',
                'account_id' => (int)$cust['id_customer'],
                'name' => $cust['nama_customer'],
                'email' => strtolower(trim($cust['email'])),
            ];
        }

        // 2. Cari di tabel users (email atau username)
        $stmt = $this->conn->prepare(
            "SELECT id_user, nama, email
             FROM users
             WHERE email IS NOT NULL AND email <> ''
               AND (LOWER(email) = :email OR username = :username)
             LIMIT 1"
        );
        $stmt->execute([':email' => $lower, ':username' => $identifier]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            return [
                'account_type' => 'user',
                'account_id' => (int)$user['id_user'],
                'name' => $user['nama'],
                'email' => strtolower(trim($user['email'])),
            ];
        }

        return null;
    }

    /**
     * Buat kode OTP 6 digit baru (berlaku 10 menit).
     */
    public function createOtp($accountType, $accountId, $email) {
        $email = strtolower(trim($email));

        // Nonaktifkan OTP lama yang belum dipakai untuk akun ini
        $invalidate = $this->conn->prepare(
            "UPDATE password_reset_otps
             SET used_at = NOW()
             WHERE account_type = :type AND account_id = :id AND used_at IS NULL"
        );
        $invalidate->execute([':type' => $accountType, ':id' => $accountId]);

        $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $otpHash = hash('sha256', $otp);

        $insert = $this->conn->prepare(
            "INSERT INTO password_reset_otps (account_type, account_id, email, otp_hash, expires_at)
             VALUES (:type, :id, :email, :hash, DATE_ADD(NOW(), INTERVAL " . self::OTP_EXPIRY_MINUTES . " MINUTE))"
        );
        $insert->execute([
            ':type' => $accountType,
            ':id' => $accountId,
            ':email' => $email,
            ':hash' => $otpHash,
        ]);

        return $otp;
    }

    /**
     * Verifikasi OTP 6 digit dan perbarui password akun secara atomik.
     *
     * @return array{ok:bool, message:string}
     */
    public function verifyAndReset($email, $otpCode, $newPassword) {
        $email = strtolower(trim((string)$email));
        $otpCode = preg_replace('/\D+/', '', (string)$otpCode);

        if ($email === '' || strlen($otpCode) !== 6) {
            return ['ok' => false, 'message' => 'Masukkan email dan 6 digit kode OTP yang valid.'];
        }
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'message' => 'Password baru minimal 6 karakter.'];
        }

        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare(
                "SELECT * FROM password_reset_otps
                 WHERE LOWER(email) = :email
                   AND used_at IS NULL
                   AND expires_at > NOW()
                 ORDER BY id_otp DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([':email' => $email]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                $this->conn->rollBack();
                return ['ok' => false, 'message' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Silakan kirim ulang OTP.'];
            }

            if ((int)$row['attempts'] >= self::MAX_ATTEMPTS) {
                $this->conn->prepare("UPDATE password_reset_otps SET used_at = NOW() WHERE id_otp = :id")
                    ->execute([':id' => $row['id_otp']]);
                $this->conn->commit();
                return ['ok' => false, 'message' => 'Terlalu banyak percobaan salah. Silakan minta kode OTP baru.'];
            }

            $inputHash = hash('sha256', $otpCode);
            if (!hash_equals($row['otp_hash'], $inputHash)) {
                $newAttempts = (int)$row['attempts'] + 1;
                $this->conn->prepare("UPDATE password_reset_otps SET attempts = :att WHERE id_otp = :id")
                    ->execute([':att' => $newAttempts, ':id' => $row['id_otp']]);
                $this->conn->commit();
                $remaining = max(0, self::MAX_ATTEMPTS - $newAttempts);
                return [
                    'ok' => false,
                    'message' => $remaining > 0
                        ? "Kode OTP salah. Sisa percobaan: {$remaining} kali."
                        : 'Kode OTP salah dan sudah terkunci. Silakan kirim ulang OTP baru.'
                ];
            }

            // OTP valid -> update password akun
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            if ($row['account_type'] === 'user') {
                $upd = $this->conn->prepare("UPDATE users SET password = :pwd WHERE id_user = :id");
            } else {
                $upd = $this->conn->prepare("UPDATE customer SET password = :pwd WHERE id_customer = :id");
            }
            $upd->execute([':pwd' => $hashedPassword, ':id' => $row['account_id']]);

            // Tandai OTP sudah terpakai
            $this->conn->prepare("UPDATE password_reset_otps SET used_at = NOW() WHERE id_otp = :id")
                ->execute([':id' => $row['id_otp']]);

            $this->conn->commit();
            return ['ok' => true, 'message' => 'Password berhasil direset! Silakan masuk menggunakan password baru Anda.'];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public static function maskEmail($email) {
        $parts = explode('@', (string)$email);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $domain = $parts[1];
        $visible = strlen($local) > 2 ? substr($local, 0, 2) : substr($local, 0, 1);
        return $visible . str_repeat('*', max(3, strlen($local) - strlen($visible))) . '@' . $domain;
    }
}
