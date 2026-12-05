<?php
/** footer.php — visit strip (hours, address, contact), footer, reservation widget (homepage). */
$today = strtolower(date('l'));
require_once __DIR__ . '/consent.php';
?>
</main>

<!-- VISIT STRIP -->
<section class="visit" aria-label="<?= e(t('find_us')) ?>"><div class="container">
  <div class="visit-col">
    <h2 class="label"><?= icon('clock', 16) ?> <?= e(t('opening_hours')) ?></h2>
    <ul class="hours">
      <?php foreach (HOURS as $d => $slots): ?>
        <li class="<?= $d === $today ? 'today' : '' ?><?= $slots ? '' : ' shut' ?>"><span><?= e(t('day_' . $d, DAY_LABELS[$d])) ?></span><span><?= e(hours_text($slots)) ?></span></li>
      <?php endforeach; ?>
    </ul>
    <?php if (HOURS_NOTE !== ''): ?><p class="quiet small"><?= e(t(HOURS_NOTE, '')) ?></p><?php endif; ?>
  </div>
  <div class="visit-col">
    <h2 class="label"><?= icon('pin', 16) ?> <?= e(t('find_us')) ?></h2>
    <p class="visit-big"><?= e(SITE['address']) ?></p>
    <p class="quiet"><?= e(SITE['area']) ?></p>
    <a class="btn btn-line" href="<?= e(SITE['map_link']) ?>" target="_blank" rel="noopener"><?= e(t('get_directions')) ?> <?= icon('arrow-r', 16) ?></a>
  </div>
  <div class="visit-col">
    <h2 class="label"><?= icon('phone', 16) ?> <?= e(t('contact_us')) ?></h2>
    <dl class="contact-list">
      <dt><?= e(t('restaurant_line')) ?></dt><dd><a href="<?= tel(SITE['phone1']) ?>"><?= e(SITE['phone1']) ?></a></dd>
      <?php if (SITE['phone2']): ?><dt><?= e(t('whatsapp_line')) ?></dt><dd><a href="https://wa.me/<?= e(SITE['whatsapp']) ?>" target="_blank" rel="noopener"><?= e(SITE['phone2']) ?></a></dd><?php endif; ?>
      <dt>E-mail</dt><dd><a href="mailto:<?= e(SITE['email']) ?>"><?= e(SITE['email']) ?></a></dd>
    </dl>
  </div>
</div></section>

<!-- FOOTER -->
<footer class="footer"><div class="container">
  <div class="footer-cols">
    <div class="footer-brand">
      <?= nani_lockup(56) ?>
      <p class="quiet"><?= e(t('footer_tagline')) ?></p>
      <p class="footer-isshin"><?= isshin_mark(32) ?><span><?= e(t('footer_isshin')) ?></span></p>
    </div>
    <div>
      <h2 class="label"><?= e(t('quick_links')) ?></h2>
      <ul class="footer-links">
        <?php foreach (nav_items() as $key => [$tk, $label]): $href = url($key); ?>
          <li><a href="<?= e($href) ?>"<?= link_attrs($href) ?>><?= e(t($tk, $label)) ?></a></li>
        <?php endforeach; ?>
        <li><a href="<?= e(RESERVATION_URL) ?>" target="_blank" rel="noopener"><?= e(t('book_table')) ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="label"><?= e(t('follow')) ?></h2>
      <ul class="footer-links">
        <?php foreach (SOCIAL as $k => $u): ?>
          <li><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= e(ucfirst(str_replace('_', ' ', $k))) ?> <span class="quiet"><?= e($k === 'instagram' ? '@' . trim(parse_url($u, PHP_URL_PATH), '/') : '') ?></span></a></li>
        <?php endforeach; ?>
        <li><a href="https://wa.me/<?= e(SITE['whatsapp']) ?>" target="_blank" rel="noopener">WhatsApp</a></li>
      </ul>
    </div>
  </div>
  <div class="footbar">
    <span>© <?= date('Y') ?> <?= e(SITE['full_name']) ?> · <?= e(SITE['address']) ?> · NIS BV · <?= e(SITE['company_no'] ?? '') ?></span>
    <span><a href="<?= e(url('privacy')) ?>"><?= e(t('privacy_link', 'Privacy')) ?></a><?php if (consent_services()): ?> · <a href="#" data-consent-open><?= e(ct('settings')) ?></a><?php endif; ?></span>
    <span>Site by <a href="https://cookinglunch.com" target="_blank" rel="noopener">Cooking Lunch</a></span>
  </div>
</div></footer>

<?php require_once __DIR__ . '/consent.php'; echo consent_payloads($PAGE_KEY ?? 'home'), consent_banner(); ?>

<script>
// Remove the old site's service worker (it cached pages) from returning visitors' browsers.
if ('serviceWorker' in navigator) {
  // Remove the old CMS's service worker, but keep the staff app's own worker (scope /staff/).
  navigator.serviceWorker.getRegistrations().then(function(rs){ rs.forEach(function(r){ if (r.scope.indexOf('/staff/') === -1) r.unregister(); }); }).catch(function(){});
}
// reveal on scroll
(function(){
  var els=document.querySelectorAll('.reveal');if(!els.length)return;
  if(!('IntersectionObserver'in window)){els.forEach(function(e){e.classList.add('in')});return;}
  var io=new IntersectionObserver(function(en){en.forEach(function(x){if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target);}})},{threshold:.12});
  els.forEach(function(e){io.observe(e)});
})();
</script>
</body>
</html>
