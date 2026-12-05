<?php
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'takeaway';
$PAGE_THEME = 'paper';
$PAGE_TITLE = t('nav_takeaway') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('takeaway_desc');
require __DIR__ . '/includes/header.php';
echo page_head(t('takeaway_eyebrow'), t('takeaway_title'), t('takeaway_sub'));
?>
<section class="section paper"><div class="container">
  <div class="order-ways">
    <p class="h3"><?= e(t('takeaway_ready')) ?></p>
    <div class="btn-row">
      <a class="btn btn-dark" href="<?= tel(SITE['phone1']) ?>"><?= icon('phone', 16) ?> <?= e(SITE['phone1']) ?></a>
      <a class="btn btn-dark-line" href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><?= icon('chat', 16) ?> <?= e(t('order_whatsapp')) ?></a>
      <?php if (ORDER['enabled']): ?><a class="btn btn-dark-line" href="<?= e(url('order')) ?>"><?= icon('bag', 16) ?> <?= e(t('order_online')) ?></a><?php endif; ?>
    </div>
  </div>
<?php $MENU_ID_PREFIX = 't'; require __DIR__ . '/includes/menu-list.php'; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
