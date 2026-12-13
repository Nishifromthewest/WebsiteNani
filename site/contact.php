<?php
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'contact';
$PAGE_TITLE = t('nav_contact') . ' | ' . SITE['full_name'];
$PAGE_DESC  = t('contact_desc');
require __DIR__ . '/includes/header.php';
echo page_head(t('contact_eyebrow'), t('contact_title'), t('contact_sub'),
    '<div class="btn-row"><a href="' . e(RESERVATION_URL) . '" target="_blank" rel="noopener" class="btn btn-brass">' . e(t('book_table')) . '</a>'
    . '<a href="' . e(SITE['map_link']) . '" target="_blank" rel="noopener" class="btn btn-line">' . e(t('get_directions')) . '</a></div>');
?>
<section class="section contact-photo"><div class="container contact-grid">
  <figure class="contact-img reveal"><img src="<?= BASE ?>/assets/images/photo-2682.webp"<?= img_srcset('assets/images/photo-2682.webp', '(min-width: 900px) 50vw, 100vw') ?> alt="" loading="lazy"></figure>
  <div class="reveal">
    <p class="label brass"><?= e(t('contact_visit')) ?></p>
    <p class="h2"><?= e(t('contact_book_line')) ?></p>
    <p class="lead"><?= e(t('footer_isshin')) ?> <a href="<?= e(url('isshin')) ?>">ISSHIN →</a></p>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
