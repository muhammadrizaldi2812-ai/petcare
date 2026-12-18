<?php
/**
 * Navbar terpadu Portal Pelanggan.
 * Grup menu: Beranda, Booking (Booking Pet Hotel + Anabul Saya), Live Tracking, Pembayaran, Notifikasi, Profile (Profil Akun + Riwayat Struk).
 */
require_once dirname(__DIR__) . '/models/Notifikasi.php';

$__page = basename($_SERVER['PHP_SELF']);
$__groups = [
    'beranda'    => ['index.php'],
    'booking'    => ['booking.php', 'my_pets.php'],
    'tracking'   => ['track.php'],
    'pembayaran' => ['pembayaran.php'],
    'notifikasi' => ['notifikasi.php'],
    'profil'     => ['profil.php', 'riwayat.php'],
];
$__active = 'beranda';
foreach ($__groups as $__g => $__pages) {
    if (in_array($__page, $__pages, true)) { $__active = $__g; break; }
}

$__unreadNotif = 0;
try {
    if (!isset($db)) { $db = (new Database())->getConnection(); }
    $__cid = (int)($customer_id ?? ($_SESSION['customer_id'] ?? 0));
    if ($__cid > 0) { $__unreadNotif = (new Notifikasi($db))->countUnread($__cid); }
} catch (Throwable $e) {
    $__unreadNotif = 0;
}

$__icons = [
    'beranda'    => '<path d="M3 10.5 12 3l9 7.5"></path><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"></path>',
    'booking'    => '<rect width="18" height="18" x="3" y="4" rx="2"></rect><path d="M16 2v4"></path><path d="M8 2v4"></path><path d="M3 10h18"></path><path d="m9 16 2 2 4-4"></path>',
    'tracking'   => '<path d="M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"></path><circle cx="12" cy="10" r="3"></circle>',
    'pembayaran' => '<rect width="20" height="14" x="2" y="5" rx="2"></rect><line x1="2" x2="22" y1="10" y2="10"></line>',
    'notifikasi' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>',
    'profil'     => '<circle cx="12" cy="8" r="5"></circle><path d="M20 21a8 8 0 0 0-16 0"></path>',
    'keluar'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" x2="9" y1="12" y2="12"></line>',
];
$__svg = function ($key) use ($__icons) {
    return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $__icons[$key] . '</svg>';
};

$__menu = [
    'beranda'    => ['index.php', 'Beranda'],
    'booking'    => ['booking.php', 'Booking'],
    'tracking'   => ['track.php', 'Live Tracking'],
    'pembayaran' => ['pembayaran.php', 'Pembayaran'],
    'notifikasi' => ['notifikasi.php', 'Notifikasi'],
    'profil'     => ['profil.php', 'Profile'],
];
?>
<div class="portal-mobile-top-actions">
    <a href="notifikasi.php" class="portal-mobile-icon-btn <?php echo $__active === 'notifikasi' ? 'active' : ''; ?>" aria-label="Notifikasi" title="Notifikasi">
        <?php echo $__svg('notifikasi'); ?>
        <?php if ($__unreadNotif > 0): ?>
            <span class="portal-notif-badge portal-mobile-badge"><?php echo $__unreadNotif > 99 ? '99+' : $__unreadNotif; ?></span>
        <?php endif; ?>
    </a>
</div>
<div class="portal-menu">
    <?php foreach ($__menu as $__key => $__m): ?>
        <a href="<?php echo $__m[0]; ?>" class="portal-link portal-link-<?php echo $__key; ?> <?php echo $__active === $__key ? 'active' : ''; ?>" aria-label="<?php echo $__m[1]; ?>" title="<?php echo $__m[1]; ?>">
            <?php echo $__svg($__key); ?><span><?php echo $__m[1]; ?></span>
            <?php if ($__key === 'notifikasi' && $__unreadNotif > 0): ?>
                <span class="portal-notif-badge"><?php echo $__unreadNotif; ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
<?php
// Sub-tab untuk grup menu yang digabung
$__subtabs = [];
if ($__active === 'booking') {
    $__subtabs = [
        'booking.php' => 'Booking Pet Hotel',
        'my_pets.php' => 'Anabul Saya',
    ];
} elseif ($__active === 'profil') {
    $__subtabs = [
        'profil.php'  => 'Profil Akun',
        'riwayat.php' => 'Riwayat Struk',
    ];
}
$GLOBALS['__portal_subtabs'] = $__subtabs;
$GLOBALS['__portal_page'] = $__page;
