<?php
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/order-lib.php';
order_session();
$order = $_SESSION['last_order'] ?? null;
unset($_SESSION['last_order']);            // show once
header('Cache-Control: no-store');
$PAGE_NOINDEX = true;
$PAGE_KEY   = 'order';
$PAGE_THEME = 'paper';
$PAGE_TITLE = t('thanks_title', ORDER['thankyou_title']) . ' | ' . SITE['full_name'];
$PAGE_DESC  = 'Thank you for your order at ' . SITE['name'] . '.';
require __DIR__ . '/includes/header.php';
?>
<section class="section paper"><div class="container ol-thanks">
<?php if (!$order): ?>
  <div class="empty-state">
    <?= mon(64, BRAND['black'], BRAND['canvas'], '') ?>
    <h1 class="h1"><?= e(t('thanks_title', ORDER['thankyou_title'])) ?></h1>
    <p><?= e(t('thanks_text', ORDER['thankyou_text'])) ?></p>
    <a href="<?= e(url('')) ?>" class="btn btn-dark"><?= e(t('home')) ?></a>
  </div>
<?php else: ?>
  <div class="ol-thanks-head reveal">
    <?= mon(72, BRAND['black'], BRAND['canvas'], '') ?>
    <h1 class="h1"><?= e(t('thanks_title', ORDER['thankyou_title'])) ?></h1>
    <p><?= e($order['confirmation_sent'] ? t('thanks_text', ORDER['thankyou_text']) : t('received')) ?></p>
    <div class="ol-readyby"><?= icon('clock', 18) ?> <?= e(t('thanks_ready')) ?> <strong><?= e($order['ready_time']) ?></strong></div>
  </div>

  <div class="ol-thanks-card reveal">
    <div class="ol-tc-head">
      <span><?= e(t('order_no')) ?> <strong><?= e($order['id']) ?></strong></span>
      <span><?= e($order['order_type_label']) ?></span>
    </div>
    <div class="ol-tc-items">
      <?php foreach ($order['items'] as $it): ?>
        <div class="ol-tc-row">
          <div><div class="nm"><?= e($it['name']) ?></div><div class="ct"><?= e($it['cat']) ?><?= $it['sub'] ? ' · ' . e($it['sub']) : '' ?></div></div>
          <div class="ln"><?= eur($it['price']) ?> × <?= (int)$it['qty'] ?> <strong><?= eur($it['price'] * $it['qty']) ?></strong></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="ol-tc-totals">
      <div class="row"><span><?= e(t('subtotal')) ?></span><span><?= eur($order['subtotal']) ?></span></div>
      <?php if ($order['discount_amount'] > 0): ?><div class="row"><span><?= e(t('discount')) ?><?= $order['coupon'] ? ' (' . e($order['coupon']) . ')' : '' ?></span><span>−<?= eur($order['discount_amount']) ?></span></div><?php endif; ?>
      <?php if ($order['delivery'] > 0): ?><div class="row"><span><?= e(t('delivery')) ?></span><span><?= eur($order['delivery']) ?></span></div><?php endif; ?>
      <div class="row total"><span><?= e(t('total')) ?></span><span><?= eur($order['total']) ?></span></div>
    </div>
    <?php if ($order['confirmation_sent']): ?>
      <p class="ol-tc-note"><?= e(t('confirm_sent')) ?> <strong><?= e($order['email']) ?></strong>.</p>
    <?php else: ?>
      <p class="ol-tc-note"><?= e(str_replace('{email}', $order['email'], t('confirm_failed'))) ?></p>
    <?php endif; ?>
  </div>

  <div class="ol-thanks-actions">
    <a href="<?= e(url('')) ?>" class="btn btn-dark-line"><?= e(t('home')) ?></a>
    <a href="<?= e(url('order')) ?>" class="btn btn-dark"><?= e(t('order_again')) ?></a>
  </div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
