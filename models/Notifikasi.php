<?php

class Notifikasi {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    public static function ensureSchema($db) {
        $db->exec("CREATE TABLE IF NOT EXISTS notifikasi_dibaca (
            id_customer INT NOT NULL,
            notif_key VARCHAR(80) NOT NULL,
            read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id_customer, notif_key),
            FOREIGN KEY (id_customer) REFERENCES customer(id_customer) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }

    private function tableExists($tableName) {
        try {
            $stmt = $this->conn->prepare("SHOW TABLES LIKE :tbl");
            $stmt->execute([':tbl' => $tableName]);
            return (bool)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function getReadMap($customerId) {
        self::ensureSchema($this->conn);
        $stmt = $this->conn->prepare("SELECT notif_key FROM notifikasi_dibaca WHERE id_customer = :cid");
        $stmt->execute([':cid' => (int)$customerId]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $k) {
            $map[$k] = true;
        }
        return $map;
    }

    public function markRead($customerId, $notifKey) {
        $notifKey = trim((string)$notifKey);
        if ($notifKey === '') return false;
        self::ensureSchema($this->conn);
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO notifikasi_dibaca (id_customer, notif_key) VALUES (:cid, :key)"
        );
        return $stmt->execute([':cid' => (int)$customerId, ':key' => $notifKey]);
    }

    public function markAllRead($customerId, array $keys) {
        if (empty($keys)) return true;
        self::ensureSchema($this->conn);
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO notifikasi_dibaca (id_customer, notif_key) VALUES (:cid, :key)"
        );
        foreach ($keys as $k) {
            $k = trim((string)$k);
            if ($k !== '') {
                $stmt->execute([':cid' => (int)$customerId, ':key' => $k]);
            }
        }
        return true;
    }

    /**
     * Kumpulkan seluruh notifikasi relevan untuk pelanggan dari:
     * - Reservasi & status Pet Hotel (termasuk peringatan overstay)
     * - Log perawatan harian anabul (Live Tracking)
     * - Status verifikasi pembayaran online
     * - Struk / transaksi selesai
     *
     * @return array{items:array<int,array<string,mixed>>, unread_count:int}
     */
    public function getForCustomer($customerId) {
        $cid = (int)$customerId;
        $readMap = $this->getReadMap($cid);
        $items = [];

        // 1. Reservasi & Status Pet Hotel
        try {
            $stmt = $this->conn->prepare("
                SELECT r.id_inap, r.status_inap, r.tgl_masuk, r.tgl_estimasi_keluar,
                       r.tgl_aktual_keluar, r.total_biaya_akhir, r.uang_muka_dp,
                       h.nama_hewan, k.nomor_kandang, k.ukuran
                FROM reservasi_inap r
                JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
                JOIN kandang k ON r.id_kandang = k.id_kandang
                WHERE h.id_customer = :cid
                ORDER BY r.id_inap DESC
                LIMIT 25
            ");
            $stmt->execute([':cid' => $cid]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $status = $r['status_inap'];
                $hewan = $r['nama_hewan'];
                $kamar = $r['nomor_kandang'] . ' (' . $r['ukuran'] . ')';
                $key = 'stay_' . $r['id_inap'] . '_' . $status;
                $ts = $r['tgl_aktual_keluar'] ?: $r['tgl_masuk'];

                if ($status === 'Booking') {
                    $title = "Booking Pet Hotel untuk {$hewan} Tercatat";
                    $msg = "Reservasi kamar {$kamar} menunggu proses check-in. Jadwal masuk: " . formatTanggalWaktu($r['tgl_masuk']) . '.';
                    $tone = 'info';
                    $link = 'track.php';
                    $cta = 'Lihat Status';
                } elseif ($status === 'Check-In') {
                    $title = "{$hewan} Sedang Menginap di Kamar {$r['nomor_kandang']}";
                    $msg = "Anabul Anda sudah check-in di kamar {$kamar}. Estimasi penjemputan: " . formatTanggalWaktu($r['tgl_estimasi_keluar']) . '.';
                    $tone = 'success';
                    $link = 'track.php';
                    $cta = 'Pantau Live Tracking';
                } elseif ($status === 'Menunggu_Pembayaran') {
                    $sisa = max(0, (float)($r['total_biaya_akhir'] ?? 0) - (float)($r['uang_muka_dp'] ?? 0));
                    $title = "Tagihan Pet Hotel {$hewan} Siap Dilunasi";
                    $msg = "Kamar {$kamar} telah selesai check-out. Sisa pembayaran: " . formatCurrency($sisa) . '. Anda dapat membayar online atau langsung di kasir.';
                    $tone = 'warning';
                    $link = 'pembayaran.php';
                    $cta = 'Bayar Sekarang';
                } elseif ($status === 'Selesai') {
                    $title = "Penginapan {$hewan} Telah Selesai";
                    $msg = "Terima kasih telah mempercayakan {$hewan} di kamar {$kamar}. Struk transaksi tersedia di menu Riwayat Struk.";
                    $tone = 'success';
                    $link = 'riwayat.php';
                    $cta = 'Lihat Riwayat';
                } else {
                    $title = "Booking Pet Hotel {$hewan} Dibatalkan";
                    $msg = "Reservasi kamar {$kamar} telah dibatalkan.";
                    $tone = 'danger';
                    $link = 'booking.php';
                    $cta = 'Booking Lagi';
                }

                $items[] = [
                    'key' => $key,
                    'category' => 'hotel',
                    'tone' => $tone,
                    'title' => $title,
                    'message' => $msg,
                    'timestamp' => $ts,
                    'link' => $link,
                    'cta' => $cta,
                    'is_read' => isset($readMap[$key]),
                ];

                // Peringatan Overstay jika masih Check-In melewati estimasi keluar
                if ($status === 'Check-In' && !empty($r['tgl_estimasi_keluar']) && strtotime($r['tgl_estimasi_keluar']) < time()) {
                    $overKey = 'overstay_' . $r['id_inap'] . '_' . date('Ymd');
                    $items[] = [
                        'key' => $overKey,
                        'category' => 'hotel',
                        'tone' => 'danger',
                        'title' => "Pengingat Penjemputan {$hewan} (Melewati Jadwal)",
                        'message' => "Estimasi penjemputan kamar {$kamar} adalah " . formatTanggalWaktu($r['tgl_estimasi_keluar']) . ". Segera hubungi kami atau lakukan penjemputan untuk menghindari tambahan denda overstay.",
                        'timestamp' => $r['tgl_estimasi_keluar'],
                        'link' => 'track.php',
                        'cta' => 'Cek Live Tracking',
                        'is_read' => isset($readMap[$overKey]),
                    ];
                }
            }
        } catch (Throwable $e) {
            error_log('Notifikasi reservasi_inap error: ' . $e->getMessage());
        }

        // 2. Log Perawatan Harian Anabul (Live Tracking)
        if ($this->tableExists('log_perawatan_inap')) {
            try {
                $stmt = $this->conn->prepare("
                    SELECT l.id_log, l.kategori, l.kondisi, l.catatan, l.created_at,
                           h.nama_hewan, k.nomor_kandang
                    FROM log_perawatan_inap l
                    JOIN reservasi_inap r ON l.id_inap = r.id_inap
                    JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
                    JOIN kandang k ON r.id_kandang = k.id_kandang
                    WHERE h.id_customer = :cid
                    ORDER BY l.created_at DESC
                    LIMIT 25
                ");
                $stmt->execute([':cid' => $cid]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $l) {
                    $key = 'care_' . $l['id_log'];
                    $kat = $l['kategori'] ?: 'Perawatan';
                    $kondisi = !empty($l['kondisi']) ? ' (' . $l['kondisi'] . ')' : '';
                    $items[] = [
                        'key' => $key,
                        'category' => 'hotel',
                        'tone' => 'info',
                        'title' => "Update {$kat} {$l['nama_hewan']}{$kondisi}",
                        'message' => ($l['catatan'] ?: "Staf mencatat aktivitas {$kat} untuk {$l['nama_hewan']} di kamar {$l['nomor_kandang']}."),
                        'timestamp' => $l['created_at'],
                        'link' => 'track.php',
                        'cta' => 'Buka Live Tracking',
                        'is_read' => isset($readMap[$key]),
                    ];
                }
            } catch (Throwable $e) {
                error_log('Notifikasi log_perawatan_inap error: ' . $e->getMessage());
            }
        }

        // 3. Status Pembayaran Online
        if ($this->tableExists('pembayaran_online')) {
            try {
                $stmt = $this->conn->prepare("
                    SELECT p.id_pembayaran, p.kode_pembayaran, p.jenis_bayar, p.nominal,
                           p.metode, p.channel, p.status_bayar, p.catatan_admin,
                           COALESCE(p.verified_at, p.created_at) AS event_time
                    FROM pembayaran_online p
                    WHERE p.id_customer = :cid
                    ORDER BY event_time DESC
                    LIMIT 25
                ");
                $stmt->execute([':cid' => $cid]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
                    $status = $p['status_bayar'];
                    $key = 'pay_' . $p['id_pembayaran'] . '_' . $status;
                    $kode = $p['kode_pembayaran'];
                    $nominal = formatCurrency($p['nominal']);

                    if (in_array($status, ['Terverifikasi', 'Disetujui', 'Lunas'], true)) {
                        $title = "Pembayaran {$kode} Terverifikasi";
                        $msg = "Pembayaran {$p['jenis_bayar']} sebesar {$nominal} via {$p['channel']} telah diverifikasi dan diterima.";
                        $tone = 'success';
                    } elseif ($status === 'Ditolak') {
                        $alasan = !empty($p['catatan_admin']) ? " Catatan: {$p['catatan_admin']}" : '';
                        $title = "Pembayaran {$kode} Ditolak";
                        $msg = "Bukti pembayaran sebesar {$nominal} belum dapat diverifikasi.{$alasan} Silakan unggah ulang bukti yang valid.";
                        $tone = 'danger';
                    } else {
                        $title = "Pembayaran {$kode} Menunggu Verifikasi";
                        $msg = "Bukti transfer {$p['jenis_bayar']} sebesar {$nominal} via {$p['channel']} sudah diterima dan sedang dicek oleh staf kami.";
                        $tone = 'warning';
                    }

                    $items[] = [
                        'key' => $key,
                        'category' => 'pembayaran',
                        'tone' => $tone,
                        'title' => $title,
                        'message' => $msg,
                        'timestamp' => $p['event_time'],
                        'link' => 'pembayaran.php',
                        'cta' => 'Lihat Pembayaran',
                        'is_read' => isset($readMap[$key]),
                    ];
                }
            } catch (Throwable $e) {
                error_log('Notifikasi pembayaran_online error: ' . $e->getMessage());
            }
        }

        // 4. Transaksi & Struk Digital Selesai
        try {
            $stmt = $this->conn->prepare("
                SELECT id_penjualan, no_faktur, total_bayar, created_at
                FROM penjualan
                WHERE id_customer = :cid AND (hidden_by_customer IS NULL OR hidden_by_customer = 0)
                ORDER BY created_at DESC
                LIMIT 15
            ");
            $stmt->execute([':cid' => $cid]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
                $key = 'sale_' . $s['id_penjualan'];
                $items[] = [
                    'key' => $key,
                    'category' => 'transaksi',
                    'tone' => 'success',
                    'title' => "Struk Digital {$s['no_faktur']} Tersedia",
                    'message' => "Transaksi sebesar " . formatCurrency($s['total_bayar']) . " telah selesai. Anda dapat membuka atau menyimpan struk digital kapan saja.",
                    'timestamp' => $s['created_at'],
                    'link' => '../struk.php?id=' . (int)$s['id_penjualan'] . '&view=customer',
                    'cta' => 'Buka Struk ↗',
                    'external' => true,
                    'is_read' => isset($readMap[$key]),
                ];
            }
        } catch (Throwable $e) {
            error_log('Notifikasi penjualan error: ' . $e->getMessage());
        }

        // Urutkan terbaru ke terlama
        usort($items, function ($a, $b) {
            $ta = strtotime((string)($a['timestamp'] ?? '')) ?: 0;
            $tb = strtotime((string)($b['timestamp'] ?? '')) ?: 0;
            return $tb <=> $ta;
        });

        $unread = 0;
        foreach ($items as $it) {
            if (empty($it['is_read'])) {
                $unread++;
            }
        }

        return [
            'items' => $items,
            'unread_count' => $unread,
        ];
    }

    public function countUnread($customerId) {
        $data = $this->getForCustomer($customerId);
        return (int)$data['unread_count'];
    }
}
