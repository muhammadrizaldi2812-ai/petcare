-- 1. Pengguna Internal (RBAC)
CREATE TABLE IF NOT EXISTS users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Entitas Pelanggan (Pemilik)
CREATE TABLE IF NOT EXISTS customer (
    id_customer INT AUTO_INCREMENT PRIMARY KEY,
    nama_customer VARCHAR(100) NOT NULL,
    telepon VARCHAR(20) NOT NULL,
    email VARCHAR(150) NULL,
    alamat TEXT NULL,
    password VARCHAR(255) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_password_resets (
    id_reset INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE,
    INDEX idx_customer_reset_expiry (expires_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_otps (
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
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_outbox (
    id_outbox INT AUTO_INCREMENT PRIMARY KEY,
    to_email VARCHAR(150) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    otp_code VARCHAR(10) NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_outbox_email (to_email, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifikasi_dibaca (
    id_customer INT NOT NULL,
    notif_key VARCHAR(80) NOT NULL,
    read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_customer, notif_key),
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Entitas Hewan Peliharaan (Child of Customer)
CREATE TABLE IF NOT EXISTS hewan_peliharaan (
    id_hewan INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    nama_hewan VARCHAR(100) NOT NULL,
    spesies VARCHAR(60) NOT NULL,
    ras VARCHAR(100) NULL,
    tanggal_lahir DATE NULL,
    berat_badan DECIMAL(5,2) NULL,
    catatan_alergi TEXT NULL,
    catatan_kebiasaan TEXT NULL,
    foto_hewan VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Entitas Fasilitas Kandang Pet Hotel
CREATE TABLE IF NOT EXISTS kandang (
    id_kandang INT AUTO_INCREMENT PRIMARY KEY,
    nomor_kandang VARCHAR(20) NOT NULL UNIQUE,
    ukuran ENUM('Small', 'Medium', 'Large', 'VIP') NOT NULL,
    tarif_per_malam DECIMAL(12,2) NOT NULL,
    status_tersedia TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- 5. Kategori Barang & Jasa
CREATE TABLE IF NOT EXISTS kategori_barang (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 6. Master Produk & Fasilitas
CREATE TABLE IF NOT EXISTS barang (
    id_barang INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    kode_barang VARCHAR(50) NOT NULL UNIQUE,
    nama_barang VARCHAR(150) NOT NULL,
    tipe_item ENUM('retail', 'repack', 'kandang') NOT NULL DEFAULT 'retail',
    stok INT DEFAULT 0,
    berat_gram INT NULL DEFAULT 0,
    harga_beli DECIMAL(12,2) DEFAULT 0.00,
    harga_jual DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori_barang(id_kategori) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 7. Transaksi Penjualan Kasir POS
CREATE TABLE IF NOT EXISTS penjualan (
    id_penjualan INT AUTO_INCREMENT PRIMARY KEY,
    id_customer INT NOT NULL,
    id_user INT NOT NULL,
    no_faktur VARCHAR(50) NOT NULL UNIQUE,
    tgl_penjualan DATE NOT NULL,
    total_bayar DECIMAL(12,2) NOT NULL,
    hidden_by_customer TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE RESTRICT,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 8. Detail Item Penjualan
CREATE TABLE IF NOT EXISTS detail_penjualan (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_penjualan INT NOT NULL,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 9. Transaksi Reservasi & Check-in Pet Hotel
CREATE TABLE IF NOT EXISTS reservasi_inap (
    id_inap INT AUTO_INCREMENT PRIMARY KEY,
    id_hewan INT NOT NULL,
    id_kandang INT NOT NULL,
    tgl_masuk DATETIME NOT NULL,
    tgl_estimasi_keluar DATETIME NOT NULL,
    tgl_aktual_keluar DATETIME NULL,
    opsi_pakan ENUM('Bawa_Mandiri', 'Disediakan_Toko') NOT NULL,
    uang_muka_dp DECIMAL(12,2) DEFAULT 0.00,
    biaya_denda_overstay DECIMAL(12,2) DEFAULT 0.00,
    total_biaya_akhir DECIMAL(12,2) NULL,
    id_penjualan INT NULL,
    status_inap ENUM('Booking', 'Check-In', 'Menunggu_Pembayaran', 'Selesai', 'Batal') NOT NULL DEFAULT 'Check-In',
    FOREIGN KEY (id_hewan) REFERENCES hewan_peliharaan(id_hewan) ON DELETE RESTRICT,
    FOREIGN KEY (id_kandang) REFERENCES kandang(id_kandang) ON DELETE RESTRICT,
    FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 11. Log Konversi Repack Pakan & Susut
CREATE TABLE IF NOT EXISTS log_repack (
    id_repack INT AUTO_INCREMENT PRIMARY KEY,
    id_barang_karung_asal INT NOT NULL,
    id_barang_eceran_target INT NOT NULL,
    jumlah_karung_asal INT NOT NULL,
    total_hasil_eceran_pack INT NOT NULL,
    selisih_susut_gram DECIMAL(10,2) NOT NULL,
    tgl_eksekusi DATETIME NOT NULL,
    id_admin INT NOT NULL,
    FOREIGN KEY (id_barang_karung_asal) REFERENCES barang(id_barang) ON DELETE RESTRICT,
    FOREIGN KEY (id_barang_eceran_target) REFERENCES barang(id_barang) ON DELETE RESTRICT,
    FOREIGN KEY (id_admin) REFERENCES users(id_user) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 13. Vendor & Pasokan Masuk
CREATE TABLE IF NOT EXISTS vendor (
    id_vendor INT AUTO_INCREMENT PRIMARY KEY,
    nama_vendor VARCHAR(100) NOT NULL,
    kontak VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pembelian (
    id_pembelian INT AUTO_INCREMENT PRIMARY KEY,
    id_vendor INT NOT NULL,
    no_faktur_pembelian VARCHAR(50) NOT NULL UNIQUE,
    tgl_pembelian DATE NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_vendor) REFERENCES vendor(id_vendor) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS detail_pembelian (
    id_detail_pembelian INT AUTO_INCREMENT PRIMARY KEY,
    id_pembelian INT NOT NULL,
    id_barang INT NOT NULL,
    jumlah INT NOT NULL,
    harga_beli DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_pembelian) REFERENCES pembelian(id_pembelian) ON DELETE CASCADE,
    FOREIGN KEY (id_barang) REFERENCES barang(id_barang) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- 14. Tabel Pengaturan Sistem & UI Theme
CREATE TABLE IF NOT EXISTS pengaturan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kunci VARCHAR(100) UNIQUE NOT NULL,
    nilai TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 15. Log Perawatan Harian Pet Hotel (Live Tracking)
CREATE TABLE IF NOT EXISTS log_perawatan_inap (
    id_log INT AUTO_INCREMENT PRIMARY KEY,
    id_inap INT NOT NULL,
    id_user INT NULL,
    kategori ENUM('Makan', 'Aktivitas', 'Kesehatan', 'Kebersihan', 'Catatan') NOT NULL DEFAULT 'Aktivitas',
    kondisi VARCHAR(60) NOT NULL DEFAULT 'Sehat & Aktif',
    catatan TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_inap) REFERENCES reservasi_inap(id_inap) ON DELETE CASCADE,
    INDEX idx_log_inap_created (id_inap, created_at)
) ENGINE=InnoDB;

-- 16. Transaksi Pembayaran Online Portal Pelanggan
CREATE TABLE IF NOT EXISTS pembayaran_online (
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
) ENGINE=InnoDB;

-- ============================================================================
-- DATA AWAL MINIMAL (FRESH LAUNCH - TANPA DATA DUMMY)
-- ============================================================================

-- Akun Staf Awal (Segera ubah password di menu Staf & Pengguna setelah login pertama)
-- Default login: admin / password  |  kasir1 / password
INSERT INTO users (id_user, nama, username, password, role) VALUES
(1, 'Administrator PetCare', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'Kasir PetCare', 'kasir1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir')
ON DUPLICATE KEY UPDATE nama=VALUES(nama);

-- Pengaturan Sistem & Tema Default
INSERT INTO pengaturan (kunci, nilai) VALUES
('nama_toko', 'PetCare POS & Hotel Management'),
('alamat_toko', 'Alamat Toko Anda'),
('telepon_toko', '0812-0000-0000'),
('email_toko', 'admin@petcare.id'),
('tarif_denda_overstay_per_jam', '15000'),
('footer_struk', 'Terima kasih atas kepercayaan Anda pada PetCare! Sehat selalu untuk anabul.'),
('warna_primary', '#0284c7'),
('warna_secondary', '#0369a1'),
('warna_sidebar', '#0f172a'),
('warna_sidebar_header', '#1e293b'),
('warna_success', '#10b981'),
('warna_danger', '#ef4444'),
('warna_warning', '#f59e0b'),
('warna_info', '#06b6d4')
ON DUPLICATE KEY UPDATE nilai=VALUES(nilai);

-- Kategori Dasar & Item Sistem Wajib Pelunasan Pet Hotel
INSERT INTO kategori_barang (id_kategori, nama_kategori) VALUES
(1, 'Pakan Kucing (Dry Food)'),
(2, 'Pakan Anjing (Dry Food)'),
(3, 'Wet Food & Treat'),
(5, 'Pet Hotel & Fasilitas'),
(6, 'Obat, Vitamin & Perawatan')
ON DUPLICATE KEY UPDATE nama_kategori=VALUES(nama_kategori);

INSERT INTO barang (id_kategori, kode_barang, nama_barang, tipe_item, stok, berat_gram, harga_beli, harga_jual)
VALUES (5, 'HOTEL-SETTLE', 'Pelunasan Pet Hotel', 'kandang', 999, 0, 0.00, 0.00)
ON DUPLICATE KEY UPDATE nama_barang=VALUES(nama_barang), tipe_item=VALUES(tipe_item), harga_jual=VALUES(harga_jual);
