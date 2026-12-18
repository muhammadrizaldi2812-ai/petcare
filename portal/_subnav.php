<?php
$__subtabs = $GLOBALS['__portal_subtabs'] ?? [];
$__page = $GLOBALS['__portal_page'] ?? basename($_SERVER['PHP_SELF']);
if (!empty($__subtabs)): ?>
<div class="portal-subnav">
    <?php foreach ($__subtabs as $__href => $__label): ?>
        <a href="<?php echo $__href; ?>" class="portal-subnav-link <?php echo $__page === $__href ? 'active' : ''; ?>"><?php echo $__label; ?></a>
    <?php endforeach; ?>
</div>
<?php endif; ?>
