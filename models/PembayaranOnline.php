<?php
require_once dirname(__DIR__) . '/config/database.php';

class PembayaranOnline {
    private $conn;
    private $table_name = "pembayaran_online";

    public function __construct($db) {
        $this->conn = $db;
        $this->ensureTable();
    }

    public function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS pembayaran_online (
            id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
            kode_pembayaran VARCHAR(40) NOT NULL UNIQUE,
            id_inap INT NOT NULL,
            id_customer INT NOT NULL,
            jenis_bayar ENUM('DP', 'Pelunasan') NOT NULL DEFAULT 'Pelunasan',
            metode ENUM('QRIS', 'Transfer_Bank', 'E_Wallet') NOT NULL DEFAULT 'QRIS',
            channel VARCHAR(60) NOT NULL DEFAULT 'QRIS PetCare',
            nominal DECIMAL(12,2) NOT NULL,
            referensi VARCHAR(100) NULL,
            bukti_file VARCHAR(255) NULL,
            status_bayar ENUM('Menunggu_Verifikasi', 'Terverifikasi', 'Ditolak') NOT NULL DEFAULT 'Menunggu_Verifikasi',
            catatan_admin VARCHAR(255) NULL,
            verified_by INT NULL,
            verified_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (id_inap) REFERENCES reservasi_inap(id_inap) ON DELETE CASCADE,
            FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE,
            INDEX idx_bayar_customer (id_customer, created_at),
            INDEX idx_bayar_status (status_bayar, created_at)
        ) ENGINE=InnoDB";
        $this->conn->exec($sql);
    }

    public function generateCode() {
        $prefix = 'PAY-' . date('Ymd') . '-';
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM {$this->table_name} WHERE kode_pembayaran LIKE :prefix");
        $like = $prefix . '%';
        $stmt->bindParam(':prefix', $like);
        $stmt->execute();
        $seq = (int)$stmt->fetchColumn() + 1;
        return $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT) . strtoupper(substr(bin2hex(random_bytes(2)), 0, 2));
    }

    public function hasPendingForBooking($id_inap, $jenis_bayar = null, $nominal = null) {
        $sql = "SELECT id_pembayaran, kode_pembayaran FROM {$this->table_name}
                WHERE id_inap = :id_inap AND status_bayar = 'Menunggu_Verifikasi'";
        $params = [':id_inap' => (int)$id_inap];
        if ($jenis_bayar !== null) {
            $sql .= " AND jenis_bayar = :jenis_bayar";
            $params[':jenis_bayar'] = $jenis_bayar;
        }
        if ($nominal !== null) {
            $sql .= " AND ABS(nominal - :nominal) < 0.01";
            $params[':nominal'] = (float)$nominal;
        }
        $sql .= " LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: false;
    }

    public function createPayment($data) {
        $kode = $this->generateCode();
        $query = "INSERT INTO {$this->table_name}
                  (kode_pembayaran, id_inap, id_customer, jenis_bayar, metode, channel, nominal, referensi, bukti_file)
                  VALUES (:kode, :id_inap, :id_customer, :jenis_bayar, :metode, :channel, :nominal, :referensi, :bukti_file)";
        $stmt = $this->conn->prepare($query);
        $ok = $stmt->execute([
            ':kode' => $kode,
            ':id_inap' => (int)$data['id_inap'],
            ':id_customer' => (int)$data['id_customer'],
            ':jenis_bayar' => $data['jenis_bayar'],
            ':metode' => $data['metode'],
            ':channel' => $data['channel'],
            ':nominal' => (float)$data['nominal'],
            ':referensi' => $data['referensi'] ?? null,
            ':bukti_file' => $data['bukti_file'] ?? null,
        ]);
        return $ok ? $kode : false;
    }

    public function getByCustomer($id_customer) {
        $query = "SELECT p.*, r.status_inap, h.nama_hewan, k.nomor_kandang, k.ukuran
                  FROM {$this->table_name} p
                  JOIN reservasi_inap r ON p.id_inap = r.id_inap
                  JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
                  JOIN kandang k ON r.id_kandang = k.id_kandang
                  WHERE p.id_customer = :id_customer
                  ORDER BY p.created_at DESC, p.id_pembayaran DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id_customer', $id_customer, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingAll() {
        $query = "SELECT p.*, r.status_inap, r.total_biaya_akhir, r.uang_muka_dp,
                         c.nama_customer, c.telepon, h.nama_hewan, k.nomor_kandang, k.ukuran
                  FROM {$this->table_name} p
                  JOIN reservasi_inap r ON p.id_inap = r.id_inap
                  JOIN customer c ON p.id_customer = c.id_customer
                  JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
                  JOIN kandang k ON r.id_kandang = k.id_kandang
                  WHERE p.status_bayar = 'Menunggu_Verifikasi'
                  ORDER BY p.created_at ASC";
        $stmt = $this->conn->query($query);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function readOne($id_pembayaran) {
        $query = "SELECT p.*, r.status_inap, r.total_biaya_akhir, r.uang_muka_dp, r.id_kandang, r.id_penjualan,
                         h.nama_hewan, k.nomor_kandang
                  FROM {$this->table_name} p
                  JOIN reservasi_inap r ON p.id_inap = r.id_inap
                  JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
                  JOIN kandang k ON r.id_kandang = k.id_kandang
                  WHERE p.id_pembayaran = :id LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id_pembayaran, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function verifyPayment($id_pembayaran, $id_user) {
        $pay = $this->readOne($id_pembayaran);
        if (!$pay || $pay['status_bayar'] !== 'Menunggu_Verifikasi') {
            return ['success' => false, 'error' => 'Pembayaran tidak ditemukan atau sudah diproses.'];
        }

        try {
            // Kunci status pembayaran secara atomik agar tidak pernah terverifikasi dua kali
            $claim = $this->conn->prepare("UPDATE {$this->table_name}
                SET status_bayar = 'Terverifikasi', verified_by = :uid, verified_at = NOW(), catatan_admin = 'Pembayaran diterima dan diverifikasi.'
                WHERE id_pembayaran = :id AND status_bayar = 'Menunggu_Verifikasi'");
            $claim->execute([':uid' => (int)$id_user, ':id' => (int)$id_pembayaran]);
            if ($claim->rowCount() === 0) {
                return ['success' => false, 'error' => 'Pembayaran ini sudah diverifikasi sebelumnya.'];
            }

            // Jika status reservasi Menunggu_Pembayaran dan nominal melunasi sisa tagihan, proses checkout POS
            $sisaBayar = max(0, (float)$pay['total_biaya_akhir'] - (float)$pay['uang_muka_dp']);
            $shouldSettle = ($pay['status_inap'] === 'Menunggu_Pembayaran' && empty($pay['id_penjualan']) && (float)$pay['nominal'] >= $sisaBayar && $sisaBayar > 0);

            if ($shouldSettle) {
                require_once dirname(__DIR__) . '/models/Penjualan.php';
                $hotelItemStmt = $this->conn->query("SELECT id_barang, kode_barang, nama_barang FROM barang WHERE kode_barang = 'HOTEL-SETTLE' LIMIT 1");
                $hotelItem = $hotelItemStmt->fetch(PDO::FETCH_ASSOC);

                if ($hotelItem) {
                    $penjualanModel = new Penjualan($this->conn);
                    $cart = [[
                        'id_barang' => (int)$hotelItem['id_barang'],
                        'kode_barang' => $hotelItem['kode_barang'],
                        'nama_barang' => $hotelItem['nama_barang'] . ' — ' . $pay['nama_hewan'] . ' (Online ' . $pay['channel'] . ')',
                        'tipe_item' => 'kandang',
                        'harga_satuan' => (float)$sisaBayar,
                        'jumlah' => 1,
                        'stay_checkout_id' => (string)$pay['id_inap']
                    ]];
                    $res = $penjualanModel->processCheckout(
                        (int)$pay['id_customer'],
                        (int)$id_user,
                        $cart,
                        (int)$pay['id_inap'],
                        (float)$pay['nominal']
                    );
                    if (!$res['success']) {
                        // Kembalikan status jika checkout POS gagal
                        $revert = $this->conn->prepare("UPDATE {$this->table_name}
                            SET status_bayar = 'Menunggu_Verifikasi', verified_by = NULL, verified_at = NULL, catatan_admin = NULL
                            WHERE id_pembayaran = :id");
                        $revert->execute([':id' => (int)$id_pembayaran]);
                        return ['success' => false, 'error' => $res['error'] ?? 'Gagal mencatat pelunasan ke POS.'];
                    }
                } else {
                    $updStay = $this->conn->prepare("UPDATE reservasi_inap SET status_inap = 'Selesai', uang_muka_dp = uang_muka_dp + :nom WHERE id_inap = :id");
                    $updStay->execute([':nom' => (float)$pay['nominal'], ':id' => (int)$pay['id_inap']]);
                    $updCage = $this->conn->prepare("UPDATE kandang SET status_tersedia = 1 WHERE id_kandang = :idk");
                    $updCage->execute([':idk' => (int)$pay['id_kandang']]);
                }
            } else {
                // Tambah ke DP / uang muka pada reservasi inap
                $updDp = $this->conn->prepare("UPDATE reservasi_inap SET uang_muka_dp = uang_muka_dp + :nom WHERE id_inap = :id");
                $updDp->execute([':nom' => (float)$pay['nominal'], ':id' => (int)$pay['id_inap']]);
            }

            return ['success' => true, 'settled' => $shouldSettle];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function rejectPayment($id_pembayaran, $id_user, $catatan = 'Bukti pembayaran tidak sesuai.') {
        $stmt = $this->conn->prepare("UPDATE {$this->table_name}
            SET status_bayar = 'Ditolak', verified_by = :uid, verified_at = NOW(), catatan_admin = :catatan
            WHERE id_pembayaran = :id AND status_bayar = 'Menunggu_Verifikasi'");
        return $stmt->execute([
            ':uid' => (int)$id_user,
            ':catatan' => $catatan ?: 'Bukti pembayaran tidak sesuai.',
            ':id' => (int)$id_pembayaran
        ]);
    }
}
