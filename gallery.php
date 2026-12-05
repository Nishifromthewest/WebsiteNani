<?php
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'gallery';
$PAGE_TITLE = t('nav_gallery') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('gallery_desc');
$imgs = require __DIR__ . '/includes/gallery-data.php';
require __DIR__ . '/includes/header.php';
echo page_head(t('gallery_eyebrow'), t('gallery_title'));
?>
<section class="section"><div class="container">
  <div class="photo-grid photo-grid--all" data-lightbox>
  <?php foreach ($imgs as $i => $img): ?>
    <button type="button" class="photo reveal" data-src="<?= e(asset($img)) ?>" aria-label="<?= e(SITE['name']) ?> — photo <?= $i + 1 ?>"><img src="<?= e(asset($img)) ?>"<?= img_srcset($img, '(min-width: 900px) 33vw, 50vw') ?> loading="lazy" alt=""></button>
  <?php endforeach; ?>
  </div>
</div></section>
<script src="<?= BASE ?>/assets/site.js?v=<?= v('assets/site.js') ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
