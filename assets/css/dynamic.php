<?php
// Dynamic CSS Generator based on Settings & Adminator System
require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/models/Pengaturan.php';

$database = new Database();
$db = $database->getConnection();
$pengaturan = new Pengaturan($db);

// Get color settings with defaults (Adminator Palette)
$warna_primary = $pengaturan->get('warna_primary') ?? '#0284c7';
$warna_secondary = $pengaturan->get('warna_secondary') ?? '#0369a1';
$warna_sidebar = $pengaturan->get('warna_sidebar') ?? '#ffffff';
$warna_sidebar_header = $pengaturan->get('warna_sidebar_header') ?? '#ffffff';
$warna_success = $pengaturan->get('warna_success') ?? '#10b981';
$warna_danger = $pengaturan->get('warna_danger') ?? '#ef4444';
$warna_warning = $pengaturan->get('warna_warning') ?? '#f59e0b';
$warna_info = $pengaturan->get('warna_info') ?? '#06b6d4';

function hexToRgba($hex, $alpha = 0.15) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
        $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
        $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    return "rgba($r, $g, $b, $alpha)";
}

function lightenHex($hex, $ratio = 0.42) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $r = hexdec($hex[0] . $hex[0]);
        $g = hexdec($hex[1] . $hex[1]);
        $b = hexdec($hex[2] . $hex[2]);
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    $r = (int)round($r + (255 - $r) * $ratio);
    $g = (int)round($g + (255 - $g) * $ratio);
    $b = (int)round($b + (255 - $b) * $ratio);
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

function darkenHex($hex, $ratio = 0.62) {
    $hex = str_replace('#', '', $hex);
    if (strlen($hex) == 3) {
        $r = hexdec($hex[0] . $hex[0]);
        $g = hexdec($hex[1] . $hex[1]);
        $b = hexdec($hex[2] . $hex[2]);
    } else {
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
    }
    $r = (int)round($r * (1 - $ratio));
    $g = (int)round($g * (1 - $ratio));
    $b = (int)round($b * (1 - $ratio));
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

$warna_primary_tint = lightenHex($warna_primary, 0.42);
$warna_primary_deep = darkenHex($warna_secondary, 0.78);
$warna_primary_deeper = darkenHex($warna_secondary, 0.88);

header('Content-Type: text/css');
header('Cache-Control: no-cache, must-revalidate');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
?>
/* Dynamic Adminator Palette Overrides */
:root {
    --color-primary: <?php echo $warna_primary; ?>;
    --color-primary-dark: <?php echo $warna_secondary; ?>;
    --color-primary-light: <?php echo $warna_primary; ?>;
    --color-primary-tint: <?php echo $warna_primary_tint; ?>;
    --color-primary-deep: <?php echo $warna_primary_deep; ?>;
    --color-primary-deeper: <?php echo $warna_primary_deeper; ?>;
    --color-primary-soft: <?php echo hexToRgba($warna_primary, 0.12); ?>;
    --color-primary-soft-dark: <?php echo hexToRgba($warna_primary_tint, 0.2); ?>;
    --color-primary-border: <?php echo hexToRgba($warna_primary, 0.28); ?>;
    --color-primary-glow: <?php echo hexToRgba($warna_primary, 0.16); ?>;
    --color-primary-glow-strong: <?php echo hexToRgba($warna_primary, 0.24); ?>;
    --color-primary-shadow: <?php echo hexToRgba($warna_primary, 0.32); ?>;
    --color-primary-shadow-strong: <?php echo hexToRgba($warna_primary, 0.45); ?>;
    --color-success: <?php echo $warna_success; ?>;
    --color-success-soft: <?php echo hexToRgba($warna_success, 0.12); ?>;
    --color-warning: <?php echo $warna_warning; ?>;
    --color-warning-soft: <?php echo hexToRgba($warna_warning, 0.15); ?>;
    --color-danger: <?php echo $warna_danger; ?>;
    --color-danger-soft: <?php echo hexToRgba($warna_danger, 0.12); ?>;
    --color-info: <?php echo $warna_info; ?>;
    --color-info-soft: <?php echo hexToRgba($warna_info, 0.12); ?>;

    /* Unified aliases for Landing & Portal */
    --lp-primary: <?php echo $warna_primary; ?>;
    --lp-primary-dark: <?php echo $warna_secondary; ?>;
    --lp-primary-soft: <?php echo hexToRgba($warna_primary, 0.12); ?>;
    --portal-primary: <?php echo $warna_primary; ?>;
    --portal-primary-dark: <?php echo $warna_secondary; ?>;
    --portal-primary-soft: <?php echo hexToRgba($warna_primary, 0.12); ?>;
}

.btn-primary {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
    border-color: transparent;
}

.btn-primary:hover {
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
    border-color: transparent;
}

.nav-link.active {
    color: #ffffff;
    background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-primary-dark) 100%);
}

.nav-link.active i {
    color: #ffffff;
}

.stat-icon.primary {
    background-color: var(--color-primary-soft);
    color: var(--color-primary);
}

.stat-icon.success {
    background-color: var(--color-success-soft);
    color: var(--color-success);
}

.stat-icon.warning {
    background-color: var(--color-warning-soft);
    color: var(--color-warning);
}

.stat-icon.danger {
    background-color: var(--color-danger-soft);
    color: var(--color-danger);
}
