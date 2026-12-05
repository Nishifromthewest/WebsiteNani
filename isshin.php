<?php
require __DIR__ . '/includes/site.php';
$PAGE_KEY   = 'isshin';
$PAGE_THEME = 'day';
$PAGE_TITLE = 'ISSHIN · ' . t('isshin_page_title') . ' | NANI';
$PAGE_DESC  = t('isshin_desc');
$MENU_I = require __DIR__ . '/includes/isshin-menu.php';
$rec = json_decode((string)@file_get_contents(__DIR__ . '/staff/data/isshin.json'), true) ?: [];
$record = trim((string)($rec['record'] ?? ''));
$L = LANG === 'nl' ? 'nl' : 'en';
require __DIR__ . '/includes/header.php';
?>
<section class="day-hero"><div class="container day-hero-grid">
  <div>
    <p class="label shu"><?= e(t('isshin_eyebrow')) ?></p>
    <h1 class="display"><?= e(t('isshin_title')) ?></h1>
    <p class="lead"><?= e(t('isshin_lead')) ?></p>
    <dl class="day-facts">
      <div><dt class="label"><?= e(t('isshin_hours')) ?></dt><dd><?= e(ISSHIN['hours'] !== '' ? ISSHIN['hours'] : t('isshin_soon')) ?></dd></div>
      <div><dt class="label"><?= e(t('find_us')) ?></dt><dd><?= e(SITE['address']) ?> · <?= e(t('isshin_inside')) ?></dd></div>
      <?php if (ISSHIN['instagram'] !== ''): $h = ltrim(ISSHIN['instagram'], '@'); ?><div><dt class="label">Instagram</dt><dd><?= preg_match('/^[A-Za-z0-9._]+$/', $h) ? '<a href="https://www.instagram.com/' . e($h) . '/" target="_blank" rel="noopener">@' . e($h) . '</a>' : e(ISSHIN['instagram']) ?></dd></div><?php endif; ?>
    </dl>
  </div>
  <div class="day-brand">
    <?= isshin_mark(150, true) ?>
    <div class="isshin-word">ISSHIN</div>
    <div class="isshin-sub"><span>COFFEE &amp; KISSATEN</span><span class="kana">いっしん</span></div>
    <p class="isshin-at"><span>ISSHIN</span><span class="hair" aria-hidden="true"></span><span>at NANI</span></p>
  </div>
</div></section>

<section class="record-band"><div class="container record-in">
  <?= isshin_mark(56, false) ?>
  <div>
    <p class="label brass"><?= e(t('isshin_record')) ?></p>
    <p class="record-t"><?= e($record !== '' ? $record : t('isshin_record_none')) ?></p>
  </div>
</div></section>

<section class="section day-menu"><div class="container">
  <div class="section-head"><p class="label shu"><?= e(t('isshin_menu_eyebrow')) ?></p><h2 class="h1"><?= e(t('isshin_menu_title')) ?></h2></div>
  <div class="day-grid">
  <?php foreach ($MENU_I as $sec): ?>
    <section class="day-sec<?= !empty($sec['hero']) ? ' day-sec-hero' : '' ?><?= !empty($sec['dark']) ? ' day-sec-dark' : '' ?>">
      <header><span class="day-kanji" lang="ja"><?= e($sec['kanji']) ?></span><h3><?= e($sec['title']) ?></h3><?php if (!empty($sec['sub'])): ?><span class="label"><?= e($sec['sub'][$L]) ?></span><?php endif; ?></header>
      <?php if (!empty($sec['lead'])): ?><p class="day-lead"><?= e($sec['lead'][$L]) ?></p><?php endif; ?>
      <ul class="day-items">
        <?php foreach ($sec['items'] as [$n, $d, $p]): ?>
          <li><div class="day-row"><span class="day-name"><?= e($n) ?></span><span class="price"><?= e($p) ?></span></div><?php if ($d !== ''): ?><p><?= e($d) ?></p><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
      <?php if (!empty($sec['note'])): ?><p class="day-note"><?= e($sec['note'][$L]) ?></p><?php endif; ?>
    </section>
  <?php endforeach; ?>
  </div>
  <p class="day-foot"><?= e(t('allergy_note')) ?> <?= e(t('isshin_close')) ?></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
