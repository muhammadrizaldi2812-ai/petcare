<?php
require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/models/Notifikasi.php';

requireCustomerLogin();

$database = new Database();
$db = $database->getConnection();
$notifModel = new Notifikasi($db);

$customer_id = (int)$_SESSION['customer_id'];

// Handle aksi tandai dibaca
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read' && !empty($_POST['notif_key'])) {
        $notifModel->markRead($customer_id, $_POST['notif_key']);
        $redirect = $_POST['redirect'] ?? 'notifikasi.php';
        // Batasi redirect hanya ke URL relatif internal
        if (preg_match('/^https?:\/\//i', $redirect) || strpos($redirect, '//') === 0) {
            $redirect = 'notifikasi.php';
        }
        header('Location: ' . $redirect);
        exit();
    } elseif ($action === 'mark_all_read') {
        $all = $notifModel->getForCustomer($customer_id);
        $keys = array_column($all['items'], 'key');
        $notifModel->markAllRead($customer_id, $keys);
        header('Location: notifikasi.php?filter=' . urlencode($_GET['filter'] ?? 'all'));
        exit();
    }
}

$notifData = $notifModel->getForCustomer($customer_id);
$allItems = $notifData['items'];
$unreadCount = (int)$notifData['unread_count'];

$filter = $_GET['filter'] ?? 'all';
$allowedFilters = ['all', 'unread', 'hotel', 'pembayaran', 'transaksi'];
if (!in_array($filter, $allowedFilters, true)) {
    $filter = 'all';
}

$filteredItems = array_values(array_filter($allItems, function ($item) use ($filter) {
    if ($filter === 'unread') {
        return empty($item['is_read']);
    }
    if (in_array($filter, ['hotel', 'pembayaran', 'transaksi'], true)) {
        return $item['category'] === $filter;
    }
    return true;
}));

function notifRelativeTime($datetime) {
    $ts = strtotime((string)$datetime);
    if (!$ts) return '-';
    $diff = time() - $ts;
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    return formatTanggalWaktu($datetime);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/dynamic.php">
    <link rel="stylesheet" href="../assets/css/portal.css?v=2.2">
    <style>
        .notif-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .notif-filters {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        .notif-pill {
            text-decoration: none;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            border: 1px solid var(--portal-border, #e2e8f0);
            background: #ffffff;
            color: var(--portal-muted, #64748b);
            transition: all 0.16s ease;
        }
        .notif-pill:hover {
            border-color: var(--portal-primary);
            color: var(--portal-primary-dark);
        }
        .notif-pill.active {
            background: linear-gradient(135deg, var(--portal-primary), var(--portal-primary-dark));
            color: #ffffff;
            border-color: transparent;
        }
        .notif-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .notif-card {
            background: #ffffff;
            border: 1px solid var(--portal-border, #e2e8f0);
            border-radius: 16px;
            padding: 18px 20px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            transition: border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .notif-card.unread {
            background: linear-gradient(90deg, var(--portal-primary-soft, rgba(2, 132, 199, 0.06)) 0%, #ffffff 35%);
            border-color: var(--color-primary-border, rgba(2, 132, 199, 0.3));
            box-shadow: 0 6px 20px -12px rgba(15, 23, 42, 0.14);
        }
        .notif-icon {
            width: 42px;
            height: 42px;
            min-width: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .notif-icon.info { background: var(--portal-primary-soft); color: var(--portal-primary-dark); }
        .notif-icon.success { background: #ecfdf5; color: #059669; }
        .notif-icon.warning { background: #fffbeb; color: #d97706; }
        .notif-icon.danger { background: #fef2f2; color: #dc2626; }
        .notif-body {
            flex: 1;
            min-width: 0;
        }
        .notif-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 4px;
            flex-wrap: wrap;
        }
        .notif-title {
            font-weight: 700;
            font-size: 0.96rem;
            color: var(--portal-ink, #0f172a);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .notif-unread-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--portal-primary);
            display: inline-block;
            flex-shrink: 0;
        }
        .notif-time {
            font-size: 0.78rem;
            color: #94a3b8;
            white-space: nowrap;
        }
        .notif-msg {
            margin: 0 0 12px;
            font-size: 0.88rem;
            line-height: 1.55;
            color: #475569;
        }
        .notif-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .notif-action-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            background: var(--portal-primary-soft);
            color: var(--portal-primary-dark);
            border: 1px solid var(--color-primary-border, rgba(2, 132, 199, 0.25));
            cursor: pointer;
            font-family: inherit;
        }
        .notif-action-link:hover {
            background: var(--portal-primary);
            color: #ffffff;
        }
        .notif-mark-btn {
            background: none;
            border: none;
            color: #64748b;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 6px;
            font-family: inherit;
        }
        .notif-mark-btn:hover {
            color: var(--portal-ink, #0f172a);
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .notif-card { padding: 14px; }
        }
    </style>
</head>
<body class="portal-body">
    <nav class="portal-nav">
        <a href="index.php" class="portal-logo">
            <span aria-hidden="true" style="display:inline-flex;align-items:center;"><svg style="width:19px;height:19px;stroke:currentColor;stroke-width:1.9;fill:none;stroke-linecap:round;stroke-linejoin:round;" viewBox="0 0 24 24"><circle cx="11" cy="4" r="2"></circle><circle cx="18" cy="8" r="2"></circle><circle cx="20" cy="16" r="2"></circle><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"></path></svg></span> <?php echo APP_NAME; ?>
        </a>
        <?php require __DIR__ . '/_nav.php'; ?>
    </nav>

    <div class="portal-container">
        <?php require __DIR__ . '/_subnav.php'; ?>
        <div class="portal-page-header">
            <div>
                <h2>Notifikasi &amp; Pembaruan</h2>
                <p>Pantau update status Pet Hotel, catatan perawatan anabul, verifikasi pembayaran, dan struk digital Anda.</p>
            </div>
            <?php if ($unreadCount > 0): ?>
                <form method="POST" style="margin: 0;">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" class="portal-btn" style="padding: 9px 16px; font-size: 0.86rem;">
                        Tandai Semua Dibaca (<?php echo $unreadCount; ?>)
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="notif-toolbar">
            <div class="notif-filters">
                <a href="notifikasi.php?filter=all" class="notif-pill <?php echo $filter === 'all' ? 'active' : ''; ?>">Semua (<?php echo count($allItems); ?>)</a>
                <a href="notifikasi.php?filter=unread" class="notif-pill <?php echo $filter === 'unread' ? 'active' : ''; ?>">Belum Dibaca (<?php echo $unreadCount; ?>)</a>
                <a href="notifikasi.php?filter=hotel" class="notif-pill <?php echo $filter === 'hotel' ? 'active' : ''; ?>">Pet Hotel &amp; Tracking</a>
                <a href="notifikasi.php?filter=pembayaran" class="notif-pill <?php echo $filter === 'pembayaran' ? 'active' : ''; ?>">Pembayaran</a>
                <a href="notifikasi.php?filter=transaksi" class="notif-pill <?php echo $filter === 'transaksi' ? 'active' : ''; ?>">Struk Transaksi</a>
            </div>
        </div>

        <?php if (empty($filteredItems)): ?>
            <div class="portal-card" style="text-align: center; padding: 48px 24px; color: #64748b;">
                <div style="width: 56px; height: 56px; border-radius: 16px; background: var(--portal-primary-soft); color: var(--portal-primary); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 14px;">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path></svg>
                </div>
                <h3 style="margin: 0 0 6px; color: var(--portal-ink);">Belum Ada Notifikasi</h3>
                <p style="margin: 0; font-size: 0.9rem;">
                    <?php echo $filter === 'unread' ? 'Semua notifikasi Anda sudah dibaca.' : 'Pembaruan booking Pet Hotel, perawatan anabul, dan pembayaran akan muncul di sini.'; ?>
                </p>
            </div>
        <?php else: ?>
            <div class="notif-list">
                <?php foreach ($filteredItems as $item): ?>
                    <article class="notif-card <?php echo empty($item['is_read']) ? 'unread' : ''; ?>">
                        <div class="notif-icon <?php echo htmlspecialchars($item['tone']); ?>" aria-hidden="true">
                            <?php if ($item['category'] === 'pembayaran'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"></rect><line x1="2" x2="22" y1="10" y2="10"></line></svg>
                            <?php elseif ($item['category'] === 'transaksi'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"></path><path d="M8 7h8"></path><path d="M8 11h8"></path><path d="M8 15h5"></path></svg>
                            <?php elseif ($item['tone'] === 'danger'): ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                            <?php else: ?>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path></svg>
                            <?php endif; ?>
                        </div>
                        <div class="notif-body">
                            <div class="notif-top">
                                <div class="notif-title">
                                    <?php if (empty($item['is_read'])): ?>
                                        <span class="notif-unread-dot" title="Belum dibaca"></span>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($item['title']); ?></span>
                                </div>
                                <span class="notif-time" title="<?php echo htmlspecialchars(formatTanggalWaktu($item['timestamp'])); ?>">
                                    <?php echo htmlspecialchars(notifRelativeTime($item['timestamp'])); ?>
                                </span>
                            </div>
                            <p class="notif-msg"><?php echo htmlspecialchars($item['message']); ?></p>
                            <div class="notif-actions">
                                <?php if (!empty($item['external'])): ?>
                                    <a href="<?php echo htmlspecialchars($item['link']); ?>" target="_blank" class="notif-action-link">
                                        <?php echo htmlspecialchars($item['cta']); ?>
                                    </a>
                                <?php else: ?>
                                    <form method="POST" style="margin: 0; display: inline;">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="notif_key" value="<?php echo htmlspecialchars($item['key']); ?>">
                                        <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($item['link']); ?>">
                                        <button type="submit" class="notif-action-link">
                                            <?php echo htmlspecialchars($item['cta']); ?> &rarr;
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if (empty($item['is_read'])): ?>
                                    <form method="POST" style="margin: 0; display: inline;">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="notif_key" value="<?php echo htmlspecialchars($item['key']); ?>">
                                        <input type="hidden" name="redirect" value="notifikasi.php?filter=<?php echo urlencode($filter); ?>">
                                        <button type="submit" class="notif-mark-btn">Tandai Dibaca</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
