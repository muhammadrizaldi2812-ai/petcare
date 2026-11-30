<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/hotel_packages.php';
require_once dirname(__DIR__) . '/models/Customer.php';
require_once dirname(__DIR__) . '/models/Inap.php';
require_once dirname(__DIR__) . '/models/Kandang.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$customerModel = new Customer($db);
$inapModel = new Inap($db);
$kandangModel = new Kandang($db);

$customer_id = $_SESSION['customer_id'];
$message = '';
$message_type = '';

// Handle Booking Form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_type = $_POST['booking_type'] ?? 'hotel';

    if ($booking_type === 'hotel') {
        $id_hewan = (int)$_POST['id_hewan'];
        $id_kandang = (int)$_POST['id_kandang'];
        $tgl_masuk = $_POST['tgl_masuk'];
        $tgl_estimasi = $_POST['tgl_estimasi_keluar'];
        $opsi_pakan = $_POST['opsi_pakan'];

        $id = $inapModel->createBooking([
            'id_hewan' => $id_hewan,
            'id_kandang' => $id_kandang,
            'tgl_masuk' => $tgl_masuk,
            'tgl_estimasi_keluar' => $tgl_estimasi,
            'opsi_pakan' => $opsi_pakan,
            'uang_muka_dp' => 0,
            'status_inap' => 'Booking'
        ]);

        if ($id) {
            $message = 'Reservasi kamar pet hotel berhasil diajukan! Staf kami akan menyiapkan kamar sebelum kedatangan anabul.';
            $message_type = 'success';
        } else {
            $message = 'Gagal mengajukan reservasi.';
            $message_type = 'error';
        }
    } else {
        $message = 'Jenis reservasi tidak valid.';
        $message_type = 'error';
    }
}

$my_pets = $customerModel->getPets($customer_id);
$cages = $kandangModel->readAll(true)->fetchAll(PDO::FETCH_ASSOC);
$my_bookings = $inapModel->getCustomerBookings($customer_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Online - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.0">
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <div class="portal-menu">
            <a href="index.php" class="portal-link">Beranda</a>
            <a href="my_pets.php" class="portal-link">Anabul Saya</a>
            <a href="track.php" class="portal-link">Live Tracking</a>
            <a href="booking.php" class="portal-link active">Booking Online</a>
            <a href="pembayaran.php" class="portal-link">Pembayaran</a>
            <a href="riwayat.php" class="portal-link">Riwayat Struk</a>
            <a href="profil.php" class="portal-link">Profil</a>
            <a href="index.php?action=logout" class="portal-link" style="color: #ef4444;">Keluar</a>
        </div>
    </nav>

    <div class="portal-container">
        <div class="portal-page-header">
            <div>
                <h2>Reservasi Kamar Hotel</h2>
                <p>Pesan fasilitas kamar inap anabul secara daring.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="portal-alert <?php echo ($message_type === 'success') ? 'portal-alert-success' : 'portal-alert-error'; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($my_pets)): ?>
            <div class="portal-empty">
                <p style="margin-bottom: 16px;">Anda belum memiliki profil hewan peliharaan.</p>
                <a href="my_pets.php" class="portal-btn">+ Daftarkan Anabul Dulu</a>
            </div>
        <?php else: ?>
            <div style="max-width: 720px; margin: 0 auto;">
                <!-- Form Booking Pet Hotel -->
                <div class="portal-card">
                    <h3 style="margin: 0 0 6px; color: var(--portal-ink); font-weight: 800; display: flex; align-items: center; gap: 8px;">
                        <span aria-hidden="true" style="display:inline-flex;align-items:center;color:var(--portal-primary);"><svg style="width:20px;height:20px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V19a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9.5"></path><path d="M9.5 21v-6a2.5 2.5 0 0 1 5 0v6"></path></svg></span> Booking Pet Hotel
                    </h3>
                    <p style="font-size: 0.88rem; color: var(--portal-muted); margin: 0 0 20px;">Lihat nama paket, harga per malam, deskripsi, dan fasilitas setelah memilih kamar.</p>

                    <form method="POST">
                        <input type="hidden" name="booking_type" value="hotel">

                        <div class="portal-form-group">
                            <label class="portal-label">Pilih Anabul Tamu</label>
                            <select name="id_hewan" required>
                                <?php foreach ($my_pets as $pet): ?>
                                    <option value="<?php echo $pet['id_hewan']; ?>">
                                        <?php echo htmlspecialchars($pet['nama_hewan']); ?> (<?php echo $pet['spesies']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="portal-form-group">
                            <label class="portal-label">Pilih Kamar / Kandang Ready</label>
                            <select name="id_kandang" required>
                                <?php foreach ($cages as $cg): ?>
                                    <?php $package = getHotelPackageDetails($cg['ukuran']); ?>
                                    <option value="<?php echo $cg['id_kandang']; ?>" data-description="<?php echo htmlspecialchars($package['description'], ENT_QUOTES); ?>" data-facilities="<?php echo htmlspecialchars(implode(' · ', $package['facilities']), ENT_QUOTES); ?>">
                                        <?php echo htmlspecialchars($package['name']); ?> — <?php echo htmlspecialchars($cg['nomor_kandang']); ?> (<?php echo htmlspecialchars($cg['ukuran']); ?> · <?php echo formatCurrency($cg['tarif_per_malam']); ?>/malam)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="customerPackageDetails" class="portal-info-box">
                                Pilih kamar untuk melihat deskripsi dan fasilitas paket.
                            </div>
                        </div>

                        <div class="portal-form-row">
                            <div>
                                <label class="portal-label">Waktu Masuk</label>
                                <input type="datetime-local" name="tgl_masuk" required value="<?php echo date('Y-m-d\TH:i'); ?>">
                            </div>
                            <div>
                                <label class="portal-label">Estimasi Keluar</label>
                                <input type="datetime-local" name="tgl_estimasi_keluar" required value="<?php echo date('Y-m-d\TH:i', strtotime('+2 days')); ?>">
                            </div>
                        </div>

                        <div class="portal-form-group" style="margin-bottom: 20px;">
                            <label class="portal-label">Pilihan Pakan</label>
                            <select name="opsi_pakan">
                                <option value="Bawa_Mandiri">Bawa Mandiri (Gratis)</option>
                                <option value="Disediakan_Toko">Disediakan Toko (+Rp 20.000/hari)</option>
                            </select>
                        </div>

                        <button type="submit" class="portal-btn" style="width: 100%;">Ajukan Booking Hotel</button>
                    </form>
                </div>
            </div>

            <!-- Riwayat Booking Saya -->
            <div class="portal-card" style="margin-top: 10px;">
                <h3 style="margin: 0 0 16px; font-weight: 800; color: var(--portal-ink); display: inline-flex; align-items: center; gap: 8px;"><svg style="width:18px;height:18px;stroke:var(--portal-primary);stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" x2="8" y1="13" y2="13"></line><line x1="16" x2="8" y1="17" y2="17"></line></svg> Riwayat Reservasi Hotel Saya</h3>
                <div class="portal-table-wrap">
                    <table class="portal-table">
                        <thead>
                            <tr>
                                <th>Anabul</th>
                                <th>Kamar</th>
                                <th>Waktu Inap</th>
                                <th>Opsi Pakan</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_bookings as $b): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($b['nama_hewan']); ?></strong></td>
                                <td><?php echo htmlspecialchars($b['nomor_kandang']); ?> (<?php echo $b['ukuran']; ?>)</td>
                                <td>
                                    <?php echo formatTanggalWaktu($b['tgl_masuk']); ?> s/d <?php echo formatTanggalWaktu($b['tgl_estimasi_keluar']); ?>
                                </td>
                                <td><?php echo str_replace('_', ' ', $b['opsi_pakan']); ?></td>
                                <td>
                                    <span class="portal-badge portal-badge-info">
                                        <?php echo $b['status_inap']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($my_bookings)): ?>
                            <tr>
                                <td colspan="5" style="text-align: center; color: #94a3b8; padding: 28px;">
                                    Belum ada riwayat reservasi hotel.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script>
        const customerRoomSelect = document.querySelector('select[name="id_kandang"]');
        const customerPackageDetails = document.getElementById('customerPackageDetails');
        customerRoomSelect.addEventListener('change', function () {
            const option = this.options[this.selectedIndex];
            if (!this.value) {
                customerPackageDetails.textContent = 'Pilih kamar untuk melihat deskripsi dan fasilitas paket.';
                return;
            }
            customerPackageDetails.innerHTML = '<strong>' + option.dataset.description + '</strong><br>Fasilitas: ' + option.dataset.facilities;
        });
        customerRoomSelect.dispatchEvent(new Event('change'));
    </script>
</body>
</html>
