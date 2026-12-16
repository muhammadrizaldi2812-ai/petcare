<?php
require_once 'config/config.php';
requireRole(['admin', 'kasir']);

require_once 'models/Penjualan.php';
require_once 'models/Barang.php';
require_once 'models/Customer.php';
require_once 'models/Inap.php';
require_once 'models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();
$penjualanModel = new Penjualan($db);
$barangModel = new Barang($db);
$customerModel = new Customer($db);
$walkInCustomerId = $customerModel->ensureWalkInCustomer();
$inapModel = new Inap($db);
$pengaturanModel = new Pengaturan($db);
$hourly_penalty_rate = (float)($pengaturanModel->get('tarif_denda_overstay_per_jam') ?? 15000);

$message = '';
$message_type = '';

// Handle Checkout Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $id_customer = (int)$_POST['id_customer'];
    $id_user = (int)$_SESSION['user_id'];
    $cartData = json_decode($_POST['cart_data'], true);
    $stay_checkout_id = !empty($_POST['stay_checkout_id']) ? (int)$_POST['stay_checkout_id'] : null;

    if (empty($cartData) || !is_array($cartData)) {
        $message = 'Keranjang belanja masih kosong!';
        $message_type = 'error';
    } else {
        // Jika tagihan inap masih berstatus Check-In / Booking, siapkan checkout otomatis sebelum pelunasan POS
        if ($stay_checkout_id) {
            $stayRow = $inapModel->readOne($stay_checkout_id);
            if ($stayRow && in_array($stayRow['status_inap'], ['Check-In', 'Booking'], true) && empty($stayRow['id_penjualan'])) {
                $inapModel->prepareCheckout($stay_checkout_id, $hourly_penalty_rate);
            }
        }

        $result = $penjualanModel->processCheckout(
            $id_customer,
            $id_user,
            $cartData,
            $stay_checkout_id,
            (float)($_POST['nominal_bayar'] ?? 0)
        );

        if ($result['success']) {
            header('Location: struk.php?id=' . $result['id_penjualan']);
            exit();
        } else {
            $message = 'Gagal memproses transaksi: ' . $result['error'];
            $message_type = 'error';
        }
    }
}

$customers = $customerModel->readAllForPOS()->fetchAll(PDO::FETCH_ASSOC);
$products = array_values(array_filter(
    $barangModel->readAll()->fetchAll(PDO::FETCH_ASSOC),
    function ($product) { return in_array($product['tipe_item'], ['retail', 'repack'], true); }
));

// Ambil item khusus pelunasan Pet Hotel
$hotelItemStmt = $db->query("SELECT id_barang, kode_barang, nama_barang FROM barang WHERE kode_barang = 'HOTEL-SETTLE' LIMIT 1");
$hotelItem = $hotelItemStmt->fetch(PDO::FETCH_ASSOC) ?: null;

// Muat semua tagihan Pet Hotel yang belum dibayar, dikelompokkan per id_customer
$unpaidByCustomer = [];
try {
    $hasOnlinePayTable = (bool)$db->query("SHOW TABLES LIKE 'pembayaran_online'")->fetchColumn();
    $onlineSubquery = $hasOnlinePayTable
        ? "(SELECT COUNT(*) FROM pembayaran_online po WHERE po.id_inap = r.id_inap AND po.status_bayar IN ('Menunggu', 'Menunggu_Verifikasi'))"
        : "0";
    $stmtUnpaid = $db->query("
        SELECT r.id_inap, r.status_inap, r.tgl_masuk, r.tgl_estimasi_keluar,
               r.uang_muka_dp, r.biaya_denda_overstay, r.total_biaya_akhir,
               h.id_customer, h.nama_hewan, k.nomor_kandang, k.ukuran, k.tarif_per_malam,
               {$onlineSubquery} AS pending_online_count
        FROM reservasi_inap r
        JOIN hewan_peliharaan h ON r.id_hewan = h.id_hewan
        JOIN kandang k ON r.id_kandang = k.id_kandang
        WHERE r.id_penjualan IS NULL
          AND r.status_inap IN ('Menunggu_Pembayaran', 'Check-In', 'Booking')
        ORDER BY FIELD(r.status_inap, 'Menunggu_Pembayaran', 'Check-In', 'Booking'), r.tgl_masuk DESC
    ");
    foreach ($stmtUnpaid->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $cid = (int)$u['id_customer'];
        if ($u['status_inap'] === 'Menunggu_Pembayaran' && $u['total_biaya_akhir'] !== null) {
            $totalBiaya = (float)$u['total_biaya_akhir'];
            $denda = (float)($u['biaya_denda_overstay'] ?? 0);
        } else {
            $calc = $inapModel->calculateBill((int)$u['id_inap'], $hourly_penalty_rate);
            $totalBiaya = $calc ? (float)$calc['total_biaya_akhir'] : (float)$u['tarif_per_malam'];
            $denda = $calc ? (float)$calc['denda_overstay'] : 0;
        }
        $dp = (float)($u['uang_muka_dp'] ?? 0);
        $sisaBayar = max(0, $totalBiaya - $dp);
        $unpaidByCustomer[$cid][] = [
            'id_inap' => (int)$u['id_inap'],
            'status_inap' => $u['status_inap'],
            'nama_hewan' => $u['nama_hewan'],
            'nomor_kandang' => $u['nomor_kandang'],
            'ukuran' => $u['ukuran'],
            'tgl_masuk' => formatTanggalWaktu($u['tgl_masuk']),
            'tgl_estimasi_keluar' => formatTanggalWaktu($u['tgl_estimasi_keluar']),
            'total_biaya_akhir' => $totalBiaya,
            'denda_overstay' => $denda,
            'uang_muka_dp' => $dp,
            'sisa_bayar' => $sisaBayar,
            'pending_online_count' => (int)$u['pending_online_count'],
        ];
    }
} catch (Throwable $e) {
    $unpaidByCustomer = [];
}

$stayCheckoutPayload = null;
if (!empty($_GET['stay_checkout'])) {
    $pendingStay = $inapModel->getPendingCheckout((int)$_GET['stay_checkout']);
    if ($pendingStay) {
        if ($hotelItem) {
            $stayCheckoutPayload = [
                'id_inap' => (int)$pendingStay['id_inap'],
                'id_customer' => (int)$pendingStay['id_customer'],
                'nama_customer' => $pendingStay['nama_customer'],
                'nama_hewan' => $pendingStay['nama_hewan'],
                'nomor_kandang' => $pendingStay['nomor_kandang'],
                'ukuran' => $pendingStay['ukuran'],
                'total_biaya_akhir' => (float)$pendingStay['total_biaya_akhir'],
                'uang_muka_dp' => (float)$pendingStay['uang_muka_dp'],
                'sisa_bayar' => (float)$pendingStay['sisa_bayar'],
                'hotel_item' => $hotelItem
            ];
        } else {
            $message = 'Item pelunasan Pet Hotel belum tersedia. Jalankan install.php untuk memperbarui database.';
            $message_type = 'error';
        }
    } else {
        $message = 'Tagihan inap tidak ditemukan atau sudah dibayar.';
        $message_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir Hibrida - <?php echo APP_NAME; ?></title>
    <?php require_once 'head_inc.php'; ?>
    <style>
        .pos-layout {
            display: grid;
            grid-template-columns: 1fr 420px;
            gap: 20px;
            align-items: start;
            margin-bottom: 36px;
        }
        .catalog-container,
        .cart-container {
            background: #ffffff;
            border: 1px solid var(--border-subtle, #e2e8f0);
            border-radius: 20px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            min-height: 0;
            box-shadow: var(--shadow-card, 0 4px 20px rgba(15, 23, 42, 0.03));
        }
        .catalog-container {
            overflow: hidden;
            height: calc(100vh - 220px);
            min-height: 480px;
        }
        .cart-container {
            position: sticky;
            top: 84px;
            max-height: calc(100vh - 110px);
            overflow-y: auto;
            padding-bottom: 24px;
        }
        #checkoutForm {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .filter-tabs {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .filter-pill {
            padding: 7px 14px;
            border-radius: 9999px;
            border: 1px solid var(--border-subtle, #e2e8f0);
            background: #f8fafc;
            color: #475569;
            font-family: inherit;
            font-size: 0.84rem;
            cursor: pointer;
            white-space: nowrap;
            font-weight: 600;
            transition: all 0.18s ease;
        }
        .filter-pill:hover {
            border-color: #cbd5e1;
            color: var(--text-primary, #0f172a);
        }
        .filter-pill.active {
            background: linear-gradient(135deg, var(--color-primary, #0284c7), var(--color-primary-dark, #0369a1));
            color: #ffffff;
            border-color: transparent;
            box-shadow: 0 6px 14px -3px rgba(2, 132, 199, 0.4);
        }
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            grid-auto-rows: 152px;
            align-content: start;
            gap: 14px;
            overflow-y: auto;
            flex: 1;
            padding-right: 5px;
        }
        .product-item-card {
            height: 152px;
            border: 1px solid var(--border-subtle, #e2e8f0);
            border-radius: 16px;
            padding: 15px;
            cursor: pointer;
            transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #f8fafc;
        }
        .product-item-card:hover {
            background: #ffffff;
            border-color: rgba(2, 132, 199, 0.45);
            transform: translateY(-3px);
            box-shadow: 0 14px 28px -12px rgba(2, 132, 199, 0.28);
        }
        .cart-scroll {
            max-height: 230px;
            min-height: 88px;
            overflow-y: auto;
            margin: 8px 0;
            padding-right: 5px;
        }
        .quick-cash-btn {
            padding: 7px 11px;
            border: 1px solid var(--border-subtle, #e2e8f0);
            border-radius: 10px;
            background: #ffffff;
            color: var(--text-primary, #0f172a);
            font-family: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .quick-cash-btn:hover {
            background: #f8fafc;
            border-color: var(--color-primary, #0284c7);
            color: var(--color-primary, #0284c7);
        }
        .unpaid-bills-box {
            display: none;
            margin-bottom: 10px;
            padding: 12px;
            border-radius: 12px;
            background: #fffbeb;
            border: 1px solid #fcd34d;
        }
        .unpaid-bills-title {
            font-size: 0.8rem;
            font-weight: 800;
            color: #92400e;
            display: flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 8px;
        }
        .unpaid-bill-item {
            background: #ffffff;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 10px;
            margin-bottom: 8px;
            font-size: 0.8rem;
            color: #334155;
        }
        .unpaid-bill-item:last-child {
            margin-bottom: 0;
        }
        .unpaid-bill-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 6px;
        }
        .unpaid-bill-badge {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }
        .unpaid-bill-badge.wait { background: #fef3c7; color: #b45309; }
        .unpaid-bill-badge.active { background: #e0f2fe; color: #0369a1; }
        .unpaid-bill-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px dashed #e2e8f0;
        }
        @media (max-width: 1100px) {
            .pos-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
            .catalog-container,
            .cart-container {
                position: static;
                height: auto;
                max-height: none;
            }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <?php 
        $role = $_SESSION['user_role'];
        require_once 'sidebar.php'; 
        ?>
        <main class="main-content">
            <?php require_once 'topbar.php'; ?>

            <div class="content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title"><i class="bi bi-cart3"></i> Kasir POS Hibrida</h1>
                        <div class="breadcrumb-nav">Transaksi ritel produk hewan, repack eceran, dan pelunasan Pet Hotel</div>
                    </div>
                    <div class="page-actions">
                        <a href="repack.php" class="btn btn-sm btn-secondary"><i class="bi bi-boxes"></i> Konversi Repack</a>
                        <a href="booking_inap.php" class="btn btn-sm btn-secondary"><i class="bi bi-building"></i> Pet Hotel</a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>">
                        <?php echo $message; ?>
                    </div>
                <?php endif; ?>

            <div class="pos-layout">
                <!-- SISI KIRI: KATALOG PRODUK -->
                <div class="catalog-container">
                    <div style="display: flex; gap: 10px; margin-bottom: 12px;">
                        <input type="text" id="searchBox" class="form-control" placeholder="Cari nama barang, pakan, atau barcode..." oninput="searchProducts(this.value)">
                    </div>

                    <div class="filter-tabs">
                        <button type="button" class="filter-pill active" data-type="all" onclick="filterProducts('all')">Semua Produk</button>
                        <button type="button" class="filter-pill" data-type="retail" onclick="filterProducts('retail')">Pakan & Ritel</button>
                        <button type="button" class="filter-pill" data-type="repack" onclick="filterProducts('repack')">Repack Eceran</button>
                    </div>

                    <div class="product-grid" id="productGrid">
                        <?php foreach ($products as $p): ?>
                        <div class="product-item-card" 
                             data-type="<?php echo $p['tipe_item']; ?>"
                             data-name="<?php echo htmlspecialchars($p['nama_barang']); ?>"
                             data-code="<?php echo htmlspecialchars($p['kode_barang']); ?>"
                             onclick='addToCart(<?php echo json_encode($p); ?>)'>
                            <div>
                                <span class="badge badge-<?php
                                    echo ($p['tipe_item'] === 'retail') ? 'primary' :
                                         (($p['tipe_item'] === 'repack') ? 'warning' : 'secondary');
                                ?>" style="font-size: 0.7rem; margin-bottom: 6px; display: inline-block;">
                                    <?php echo strtoupper($p['tipe_item']); ?>
                                </span>
                                <div style="font-weight: 600; font-size: 0.95rem; color: #1e293b; margin-bottom: 6px; line-height: 1.3;">
                                    <?php echo htmlspecialchars($p['nama_barang']); ?>
                                </div>
                            </div>
                            <div style="margin-top: 10px;">
                                <div style="font-size: 1.05rem; font-weight: 700; color: var(--color-primary);">
                                    <?php echo formatCurrency($p['harga_jual']); ?>
                                </div>
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                    Stok: <strong><?php echo $p['stok']; ?></strong> item
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- SISI KANAN: KERANJANG BELANJA & PEMBAYARAN -->
                <div class="cart-container">
                    <form method="POST" id="checkoutForm" onsubmit="return validateCheckout()">
                        <input type="hidden" name="action" id="checkoutActionInput" value="checkout">
                        <input type="hidden" name="cart_data" id="cartInput" value="[]">
                        <input type="hidden" name="stay_checkout_id" id="stayCheckoutInput" value="">
                        <input type="hidden" name="id_customer" id="checkoutCustomerInput" value="">

                        <?php if ($stayCheckoutPayload): ?>
                        <div class="alert alert-info" style="margin-bottom: 10px;">
                            <strong>Pelunasan Pet Hotel</strong><br>
                            Pelanggan: <?php echo htmlspecialchars($stayCheckoutPayload['nama_customer']); ?> ·
                            Anabul: <?php echo htmlspecialchars($stayCheckoutPayload['nama_hewan']); ?> ·
                            Kamar: <?php echo htmlspecialchars($stayCheckoutPayload['nomor_kandang']); ?>
                            <br>Sisa pembayaran: <strong><?php echo formatCurrency($stayCheckoutPayload['sisa_bayar']); ?></strong>
                            (total <?php echo formatCurrency($stayCheckoutPayload['total_biaya_akhir']); ?>, DP <?php echo formatCurrency($stayCheckoutPayload['uang_muka_dp']); ?>)
                        </div>
                        <?php endif; ?>

                        <!-- Data Pelanggan -->
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label for="id_customer" style="font-weight: 600; font-size: 0.85rem;">Pelanggan</label>
                            <select id="id_customer" required class="form-control" onchange="onCustomerChanged()">
                                <?php foreach ($customers as $c):
                                    $cid = (int)$c['id_customer'];
                                    $unpaidCount = isset($unpaidByCustomer[$cid]) ? count($unpaidByCustomer[$cid]) : 0;
                                ?>
                                    <option value="<?php echo $cid; ?>" <?php echo ($cid === $walkInCustomerId) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($c['nama_customer']); ?><?php if ($cid !== $walkInCustomerId): ?> (<?php echo htmlspecialchars($c['telepon']); ?>)<?php else: ?> — tanpa data pribadi<?php endif; ?><?php if ($unpaidCount > 0): ?> — [<?php echo $unpaidCount; ?> Tagihan Belum Bayar]<?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small style="color: #64748b;">Pilih pelanggan untuk melihat tagihan Pet Hotel yang belum dibayar atau mencatat riwayat.</small>
                        </div>

                        <!-- Tagihan Belum Dibayar milik Pelanggan Terpilih -->
                        <div id="unpaidBillsBox" class="unpaid-bills-box"></div>

                        <!-- List Items Keranjang -->
                        <div class="cart-scroll" id="cartItems">
                            <div style="text-align: center; color: #94a3b8; padding: 30px;">
                                Keranjang kosong. Klik produk di sebelah kiri untuk menambahkan.
                            </div>
                        </div>

                        <!-- Ringkasan & Pembayaran -->
                        <div style="border-top: 2px dashed #e2e8f0; padding-top: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px;">
                                <span style="font-size: 1rem; color: #475569; font-weight: 600;">Total Bayar:</span>
                                <span id="totalBayarDisplay" style="font-size: 1.5rem; font-weight: 800; color: var(--color-primary);">Rp 0</span>
                            </div>

                            <div class="form-group" style="margin-bottom: 8px;">
                                <label for="nominalBayar" style="font-size: 0.85rem; font-weight: 600;">Nominal Bayar / Uang Tunai</label>
                                <input type="number" id="nominalBayar" name="nominal_bayar" class="form-control" placeholder="0" min="0" oninput="calculateChange()">
                            </div>

                            <!-- Tombol Uang Pas / Cepat -->
                            <div style="display: flex; gap: 6px; margin-bottom: 10px;">
                                <button type="button" class="quick-cash-btn" onclick="setQuickCash('pas')">Uang Pas</button>
                                <button type="button" class="quick-cash-btn" onclick="setQuickCash(50000)">50K</button>
                                <button type="button" class="quick-cash-btn" onclick="setQuickCash(100000)">100K</button>
                                <button type="button" class="quick-cash-btn" onclick="setQuickCash(200000)">200K</button>
                            </div>

                            <div style="display: flex; justify-content: space-between; font-size: 0.95rem; margin-bottom: 15px;">
                                <span>Kembalian:</span>
                                <strong id="kembalianDisplay">Rp 0</strong>
                            </div>

                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn btn-secondary" style="flex: 1;" onclick="clearCart()">Batal</button>
                                <button type="submit" class="btn btn-primary" style="flex: 2; font-weight: bold; font-size: 1rem;">
                                    <i class="bi bi-printer"></i> Bayar & Cetak Nota
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
            </div>
        </main>
    </div>

    <script src="assets/js/adminator.js"></script>
    <script src="assets/js/kasir.js?v=3.2"></script>
    <script>
        const stayCheckoutPayload = <?php echo json_encode($stayCheckoutPayload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        const unpaidByCustomer = <?php echo json_encode($unpaidByCustomer, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        const hotelSettleItem = <?php echo json_encode($hotelItem, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        let activeStayCheckoutId = null;

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function syncCheckoutAssignments() {
            document.getElementById('checkoutCustomerInput').value = document.getElementById('id_customer').value;
        }

        function onCustomerChanged() {
            syncCheckoutAssignments();
            // Jika ganti pelanggan, hapus item pelunasan inap pelanggan sebelumnya dari keranjang
            if (activeStayCheckoutId && !stayCheckoutPayload) {
                removeStayBillFromCart();
            }
            renderUnpaidBillsForCustomer(document.getElementById('id_customer').value);
        }

        function renderUnpaidBillsForCustomer(customerId) {
            const box = document.getElementById('unpaidBillsBox');
            if (!box) return;
            const bills = unpaidByCustomer[String(customerId)] || [];
            if (!bills.length) {
                box.style.display = 'none';
                box.innerHTML = '';
                return;
            }

            const statusLabels = {
                'Menunggu_Pembayaran': { text: 'Menunggu Pembayaran', cls: 'wait' },
                'Check-In': { text: 'Sedang Menginap', cls: 'active' },
                'Booking': { text: 'Booking Belum Bayar', cls: 'active' }
            };

            let html = `<div class="unpaid-bills-title"><i class="bi bi-exclamation-circle-fill"></i> Tagihan Belum Dibayar (${bills.length})</div>`;
            bills.forEach(function (bill) {
                const st = statusLabels[bill.status_inap] || { text: bill.status_inap, cls: 'wait' };
                const isSelected = String(activeStayCheckoutId) === String(bill.id_inap);
                const onlineNote = bill.pending_online_count > 0
                    ? `<div style="margin-top:4px; color:#b45309; font-size:0.74rem;"><i class="bi bi-clock-history"></i> Ada bukti transfer online menunggu verifikasi</div>`
                    : '';
                const dendaNote = bill.denda_overstay > 0
                    ? ` · Denda: Rp ${Number(bill.denda_overstay).toLocaleString('id-ID')}`
                    : '';
                const btnHtml = isSelected
                    ? `<button type="button" class="btn btn-sm btn-secondary" onclick="removeStayBillFromCart()">Hapus dari Keranjang</button>`
                    : `<button type="button" class="btn btn-sm btn-primary" onclick="addUnpaidBillToCart(${bill.id_inap})"><i class="bi bi-plus-circle"></i> Bayar Tagihan Ini</button>`;

                html += `
                    <div class="unpaid-bill-item">
                        <div class="unpaid-bill-top">
                            <div>
                                <div style="font-weight:700; color:#0f172a;">Pet Hotel — ${escapeHtml(bill.nama_hewan)}</div>
                                <div style="color:#64748b; font-size:0.75rem;">Kamar ${escapeHtml(bill.nomor_kandang)} (${escapeHtml(bill.ukuran)}) · Masuk ${escapeHtml(bill.tgl_masuk)}</div>
                            </div>
                            <span class="unpaid-bill-badge ${st.cls}">${st.text}</span>
                        </div>
                        <div style="color:#475569; font-size:0.76rem;">
                            Total: Rp ${Number(bill.total_biaya_akhir).toLocaleString('id-ID')} · DP: Rp ${Number(bill.uang_muka_dp).toLocaleString('id-ID')}${dendaNote}
                        </div>
                        ${onlineNote}
                        <div class="unpaid-bill-footer">
                            <div>
                                <span style="font-size:0.72rem; color:#64748b;">Sisa Bayar:</span>
                                <strong style="font-size:0.95rem; color:#b45309; display:block;">Rp ${Number(bill.sisa_bayar).toLocaleString('id-ID')}</strong>
                            </div>
                            ${btnHtml}
                        </div>
                    </div>
                `;
            });

            box.innerHTML = html;
            box.style.display = 'block';
        }

        function addUnpaidBillToCart(idInap) {
            if (!hotelSettleItem) {
                alert('Item pelunasan Pet Hotel (HOTEL-SETTLE) belum tersedia di master barang.');
                return;
            }
            const customerId = String(document.getElementById('id_customer').value);
            const bills = unpaidByCustomer[customerId] || [];
            const bill = bills.find(b => Number(b.id_inap) === Number(idInap));
            if (!bill) return;

            // Hapus tagihan inap lain jika sebelumnya sudah ada di keranjang
            for (let i = cart.length - 1; i >= 0; i--) {
                if (cart[i].stay_checkout_id) {
                    cart.splice(i, 1);
                }
            }

            activeStayCheckoutId = String(bill.id_inap);
            document.getElementById('stayCheckoutInput').value = bill.id_inap;
            syncCheckoutAssignments();

            cart.push({
                id_barang: parseInt(hotelSettleItem.id_barang),
                kode_barang: hotelSettleItem.kode_barang,
                nama_barang: hotelSettleItem.nama_barang + ' — ' + bill.nama_hewan + ' (Kamar ' + bill.nomor_kandang + ')',
                tipe_item: 'kandang',
                harga_satuan: parseFloat(bill.sisa_bayar),
                jumlah: 1,
                stay_checkout_id: activeStayCheckoutId
            });
            renderCart();
            renderUnpaidBillsForCustomer(customerId);
        }

        function removeStayBillFromCart() {
            for (let i = cart.length - 1; i >= 0; i--) {
                if (cart[i].stay_checkout_id) {
                    cart.splice(i, 1);
                }
            }
            activeStayCheckoutId = null;
            document.getElementById('stayCheckoutInput').value = '';
            renderCart();
            renderUnpaidBillsForCustomer(document.getElementById('id_customer').value);
        }

        function activateStayCheckout() {
            if (!stayCheckoutPayload) return;

            activeStayCheckoutId = String(stayCheckoutPayload.id_inap);
            document.getElementById('stayCheckoutInput').value = stayCheckoutPayload.id_inap;
            document.getElementById('id_customer').value = stayCheckoutPayload.id_customer;
            document.getElementById('id_customer').disabled = true;
            syncCheckoutAssignments();

            cart.push({
                id_barang: parseInt(stayCheckoutPayload.hotel_item.id_barang),
                kode_barang: stayCheckoutPayload.hotel_item.kode_barang,
                nama_barang: stayCheckoutPayload.hotel_item.nama_barang + ' — ' + stayCheckoutPayload.nama_hewan,
                tipe_item: 'kandang',
                harga_satuan: parseFloat(stayCheckoutPayload.sisa_bayar),
                jumlah: 1,
                stay_checkout_id: activeStayCheckoutId
            });
            renderCart();
            renderUnpaidBillsForCustomer(stayCheckoutPayload.id_customer);
        }

        function setQuickCash(val) {
            let total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
            if (val === 'pas') {
                document.getElementById('nominalBayar').value = total;
            } else {
                document.getElementById('nominalBayar').value = val;
            }
            calculateChange();
        }

        function validateCheckout() {
            if (cart.length === 0) {
                alert('Keranjang belanja masih kosong!');
                return false;
            }
            let total = cart.reduce((sum, item) => sum + (item.harga_satuan * item.jumlah), 0);
            let bayar = parseFloat(document.getElementById('nominalBayar').value) || 0;
            if (bayar < total) {
                alert('Nominal pembayaran kurang!');
                return false;
            }
            return true;
        }

        syncCheckoutAssignments();
        filterProducts('all');
        activateStayCheckout();
    </script>
</body>
</html>
