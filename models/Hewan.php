<?php
class Hewan {
    private $conn;
    private $table_name = "hewan_peliharaan";

    public $id_hewan;
    public $id_customer;
    public $nama_hewan;
    public $spesies;
    public $ras;
    public $tanggal_lahir;
    public $berat_badan;
    public $catatan_alergi;
    public $catatan_kebiasaan;
    public $foto_hewan;

    private static $schemaChecked = false;

    public function __construct($db) {
        $this->conn = $db;
    }

    public static function ensureSchema($db) {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;
        try {
            $col = $db->query("SHOW COLUMNS FROM hewan_peliharaan LIKE 'spesies'")->fetch(PDO::FETCH_ASSOC);
            if ($col && stripos((string)$col['Type'], 'enum') !== false) {
                $db->exec("ALTER TABLE hewan_peliharaan MODIFY COLUMN spesies VARCHAR(60) NOT NULL");
            }
            $fotoCol = $db->query("SHOW COLUMNS FROM hewan_peliharaan LIKE 'foto_hewan'")->fetch(PDO::FETCH_ASSOC);
            if (!$fotoCol) {
                $db->exec("ALTER TABLE hewan_peliharaan ADD COLUMN foto_hewan VARCHAR(255) NULL AFTER catatan_kebiasaan");
            }
        } catch (PDOException $e) {
            // abaikan jika sudah sesuai
        }
    }

    public static function getPhotoUrl($pet, $prefix = '') {
        $foto = trim((string)($pet['foto_hewan'] ?? ''));
        if ($foto !== '') {
            $abs = dirname(__DIR__) . '/' . ltrim($foto, '/');
            if (is_file($abs)) {
                return $prefix . ltrim($foto, '/');
            }
        }
        $spesies = $pet['spesies'] ?? 'Kucing';
        if ($spesies === 'Kucing') {
            return $prefix . 'assets/img/pet-cat-cozy.jpg';
        }
        return $prefix . 'assets/img/pet-dog-comfort.jpg';
    }

    public static function handlePhotoUpload($file, $oldPhoto = null) {
        if (empty($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'path' => $oldPhoto, 'uploaded' => false];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Gagal mengunggah file foto. Silakan coba lagi.'];
        }
        if ($file['size'] > 3 * 1024 * 1024) {
            return ['ok' => false, 'error' => 'Ukuran foto maksimal 3 MB.'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WEBP.'];
        }
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['ok' => false, 'error' => 'File yang diunggah bukan gambar yang valid.'];
        }

        $uploadDir = dirname(__DIR__) . '/uploads/hewan';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $safeName = 'pet_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $target = $uploadDir . '/' . $safeName;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
        }

        self::deletePhotoFile($oldPhoto);
        return ['ok' => true, 'path' => 'uploads/hewan/' . $safeName, 'uploaded' => true];
    }

    public static function deletePhotoFile($relativePath) {
        $rel = ltrim(trim((string)$relativePath), '/');
        if ($rel !== '' && strpos($rel, 'uploads/hewan/') === 0) {
            $abs = dirname(__DIR__) . '/' . $rel;
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
    }

    private function resolveSpecies($data) {
        $spesies = trim((string)($data['spesies'] ?? 'Kucing'));
        if ($spesies === 'Lainnya') {
            $custom = trim((string)($data['spesies_lainnya'] ?? ''));
            if ($custom !== '') {
                return substr($custom, 0, 60);
            }
        }
        return substr($spesies, 0, 60);
    }

    public function create($data) {
        self::ensureSchema($this->conn);
        $query = "INSERT INTO " . $this->table_name . "
                  SET id_customer=:id_customer, nama_hewan=:nama_hewan, spesies=:spesies,
                      ras=:ras, tanggal_lahir=:tanggal_lahir, berat_badan=:berat_badan,
                      catatan_alergi=:catatan_alergi, catatan_kebiasaan=:catatan_kebiasaan,
                      foto_hewan=:foto_hewan";

        $stmt = $this->conn->prepare($query);

        $spesies = $this->resolveSpecies($data);
        $tgl = !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null;
        $berat = !empty($data['berat_badan']) ? (float)$data['berat_badan'] : null;
        $ras = !empty($data['ras']) ? $data['ras'] : null;
        $alergi = !empty($data['catatan_alergi']) ? $data['catatan_alergi'] : null;
        $kebiasaan = !empty($data['catatan_kebiasaan']) ? $data['catatan_kebiasaan'] : null;
        $foto = !empty($data['foto_hewan']) ? $data['foto_hewan'] : null;

        $stmt->bindParam(':id_customer', $data['id_customer']);
        $stmt->bindParam(':nama_hewan', $data['nama_hewan']);
        $stmt->bindParam(':spesies', $spesies);
        $stmt->bindParam(':ras', $ras);
        $stmt->bindParam(':tanggal_lahir', $tgl);
        $stmt->bindParam(':berat_badan', $berat);
        $stmt->bindParam(':catatan_alergi', $alergi);
        $stmt->bindParam(':catatan_kebiasaan', $kebiasaan);
        $stmt->bindParam(':foto_hewan', $foto);

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    public function readAll($id_customer = null) {
        self::ensureSchema($this->conn);
        $query = "SELECT h.*, c.nama_customer, c.telepon as customer_telepon 
                  FROM " . $this->table_name . " h
                  JOIN customer c ON h.id_customer = c.id_customer ";

        if ($id_customer) {
            $query .= " WHERE h.id_customer = :id_customer ";
        }
        $query .= " ORDER BY h.id_hewan DESC";

        $stmt = $this->conn->prepare($query);
        if ($id_customer) {
            $stmt->bindParam(':id_customer', $id_customer);
        }
        $stmt->execute();
        return $stmt;
    }

    public function readOne($id) {
        self::ensureSchema($this->conn);
        $query = "SELECT h.*, c.nama_customer, c.telepon as customer_telepon, c.alamat as customer_alamat
                  FROM " . $this->table_name . " h
                  JOIN customer c ON h.id_customer = c.id_customer
                  WHERE h.id_hewan = :id LIMIT 1";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function update($id, $data) {
        self::ensureSchema($this->conn);
        $hasFotoKey = array_key_exists('foto_hewan', $data);
        $query = "UPDATE " . $this->table_name . "
                  SET nama_hewan=:nama_hewan, spesies=:spesies, ras=:ras,
                      tanggal_lahir=:tanggal_lahir, berat_badan=:berat_badan,
                      catatan_alergi=:catatan_alergi, catatan_kebiasaan=:catatan_kebiasaan"
                  . ($hasFotoKey ? ", foto_hewan=:foto_hewan" : "") . "
                  WHERE id_hewan=:id";

        $stmt = $this->conn->prepare($query);

        $spesies = $this->resolveSpecies($data);
        $tgl = !empty($data['tanggal_lahir']) ? $data['tanggal_lahir'] : null;
        $berat = !empty($data['berat_badan']) ? (float)$data['berat_badan'] : null;
        $ras = !empty($data['ras']) ? $data['ras'] : null;
        $alergi = !empty($data['catatan_alergi']) ? $data['catatan_alergi'] : null;
        $kebiasaan = !empty($data['catatan_kebiasaan']) ? $data['catatan_kebiasaan'] : null;

        $stmt->bindParam(':nama_hewan', $data['nama_hewan']);
        $stmt->bindParam(':spesies', $spesies);
        $stmt->bindParam(':ras', $ras);
        $stmt->bindParam(':tanggal_lahir', $tgl);
        $stmt->bindParam(':berat_badan', $berat);
        $stmt->bindParam(':catatan_alergi', $alergi);
        $stmt->bindParam(':catatan_kebiasaan', $kebiasaan);
        if ($hasFotoKey) {
            $foto = !empty($data['foto_hewan']) ? $data['foto_hewan'] : null;
            $stmt->bindParam(':foto_hewan', $foto);
        }
        $stmt->bindParam(':id', $id);

        return $stmt->execute();
    }

    public function delete($id) {
        $existing = $this->readOne($id);
        $query = "DELETE FROM " . $this->table_name . " WHERE id_hewan = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        if ($stmt->execute()) {
            if ($existing && !empty($existing['foto_hewan'])) {
                self::deletePhotoFile($existing['foto_hewan']);
            }
            return true;
        }
        return false;
    }
}
