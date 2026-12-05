<?php
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'menu';
$PAGE_THEME = 'paper';
$PAGE_TITLE = t('nav_menu') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('menu_desc');
require __DIR__ . '/includes/header.php';
echo page_head(t('menu_eyebrow'), t('menu_title'), t('menu_sub'),
    '<div class="btn-row"><a href="' . e(RESERVATION_URL) . '" target="_blank" rel="noopener" class="btn btn-brass">' . e(t('book_table')) . '</a>'
    . (ORDER['enabled'] ? '<a href="' . e(url('order')) . '" class="btn btn-line">' . e(t('order_online')) . '</a>' : '') . '</div>');
?>
<section class="section paper"><div class="container">
<?php $MENU_ID_PREFIX = ''; require __DIR__ . '/includes/menu-list.php'; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
