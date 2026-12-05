<?php
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/home-content.php';
$PAGE_KEY = 'home';
require __DIR__ . '/includes/header.php';
$today = strtolower(date('l'));
?>
<!-- HERO -->
<section class="hero">
  <img class="hero-img" src="<?= e(asset(hc('hero.image'))) ?>"<?= img_srcset(hc('hero.image')) ?> alt="" fetchpriority="high">
  <div class="hero-shade" aria-hidden="true"></div>
  <div class="container hero-inner">
    <p class="label brass"><?= e(hc('hero.eyebrow')) ?></p>
    <h1 class="display"><?= e(hc('hero.title')) ?></h1>
    <p class="hero-sub"><?= e(hc('hero.subtitle')) ?></p>
    <div class="btn-row">
      <a href="<?= e(RESERVATION_URL) ?>" target="_blank" rel="noopener" class="btn btn-brass"><?= e(t('book_table')) ?></a>
      <a href="<?= e(url('menu')) ?>" class="btn btn-line"><?= e(t('view_menu')) ?></a>
      <?php if (ORDER['enabled']): ?><a href="<?= e(url('order')) ?>" class="btn-text"><?= e(t('order_online')) ?> <?= icon('arrow-r', 16) ?></a><?php endif; ?>
    </div>
    <?php $os = open_status(); ?><p class="hero-today"><span class="os-dot<?= $os['open'] ? ' is-open' : '' ?>" aria-hidden="true"></span><span class="label"><?= e($os['text']) ?></span> <span class="tb-sep" aria-hidden="true">·</span> <a href="<?= tel(SITE['phone1']) ?>"><?= e(SITE['phone1']) ?></a></p>
  </div>
</section>

<?php if (home_section('about')): ?>
<!-- STORY -->
<section class="section story"><div class="container story-grid reveal">
  <figure class="story-img"><img src="<?= e(asset(hc('about.image'))) ?>"<?= img_srcset(hc('about.image'), '(min-width: 900px) 50vw, 100vw') ?> alt="<?= e(hc('about.image_alt')) ?>" loading="lazy"></figure>
  <div class="story-text">
    <p class="label brass"><?= e(hc('about.eyebrow')) ?></p>
    <h2 class="h1"><?= e(hc('about.title')) ?></h2>
    <p class="lead"><?= e(hc('about.text')) ?></p>
    <p><?= e(hc('about.text2')) ?></p>
    <a href="<?= e(url(hc('about.btn_link'))) ?>" class="btn-text"><?= e(hc('about.btn_text')) ?> <?= icon('arrow-r', 16) ?></a>
  </div>
</div></section>
<?php endif; ?>

<?php if (home_section('howto')): ?>
<!-- HOW TO EAT AT NANI -->
<section class="section howto"><div class="container">
  <div class="section-head reveal">
    <p class="label brass"><?= e(hc('howto.eyebrow')) ?></p>
    <h2 class="h1"><?= e(hc('howto.title')) ?></h2>
  </div>
  <ol class="steps">
    <?php foreach (hc('howto.items', []) as $n => $s): ?>
      <li class="step step-<?= $n + 1 ?> reveal">
        <span class="step-no"><?= $n + 1 ?></span>
        <span class="step-kanji" lang="ja"><?= e($s['kanji']) ?></span>
        <span class="label step-reading"><?= e($s['reading']) ?></span>
        <h3><?= e($s['title']) ?></h3>
        <p><?= e($s['text']) ?></p>
      </li>
    <?php endforeach; ?>
  </ol>
  <p class="howto-note reveal"><?= e(hc('howto.note')) ?></p>
</div></section>
<?php endif; ?>

<?php if (home_section('dishes')): ?>
<!-- FROM THE COUNTER -->
<section class="section dishes"><div class="container">
  <div class="section-head section-head--row reveal">
    <div>
      <p class="label brass"><?= e(hc('dishes.eyebrow')) ?></p>
      <h2 class="h1"><?= e(hc('dishes.title')) ?></h2>
    </div>
    <a href="<?= e(url('menu')) ?>" class="btn-text"><?= e(hc('dishes.link')) ?> <?= icon('arrow-r', 16) ?></a>
  </div>
  <div class="dish-grid">
    <?php foreach (hc('dishes.items', []) as $d): ?>
      <article class="dish-card reveal">
        <div class="dish-card-img"><img src="<?= e(asset($d['image'])) ?>"<?= img_srcset($d['image'], '(min-width: 900px) 25vw, (min-width: 600px) 50vw, 100vw') ?> alt="<?= e($d['name']) ?>" loading="lazy"></div>
        <div class="dish-card-body">
          <div class="dish-card-head">
            <h3><?= e($d['name']) ?></h3>
            <span class="price"><?= e($d['price']) ?></span>
          </div>
          <?php if (!empty($d['tag'])): ?><span class="tag tag-house"><?= e($d['tag']) ?></span><?php endif; ?>
          <p><?= e($d['desc']) ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (home_section('quote')): ?>
<!-- SAID AT THE TABLE -->
<section class="quote"><div class="container reveal">
  <p class="label"><?= e(hc('quote.eyebrow')) ?></p>
  <blockquote>
    <p>“<?= e(hc('quote.text')) ?>”</p>
    <footer><?= e(hc('quote.author')) ?></footer>
  </blockquote>
</div></section>
<?php endif; ?>

<?php if (home_section('isshin')): ?>
<!-- ISSHIN — the daytime kissaten -->
<section class="section isshin" id="isshin"><div class="container isshin-grid">
  <div class="isshin-brand reveal">
    <div class="isshin-lockup">
      <?= isshin_mark(88, true) ?>
      <div>
        <div class="isshin-word">ISSHIN</div>
        <div class="isshin-sub"><span>COFFEE &amp; KISSATEN</span><span class="kana">いっしん</span></div>
      </div>
    </div>
    <p class="isshin-at"><span>ISSHIN</span><span class="hair" aria-hidden="true"></span><span>at NANI</span></p>
    <p class="isshin-whisper"><?= e(hc('isshin.whisper')) ?></p>
  </div>
  <div class="isshin-text reveal">
    <p class="label shu"><?= e(hc('isshin.eyebrow')) ?> <span class="tag tag-soft"><?= e(t('isshin_status')) ?></span></p>
    <h2 class="h1"><?= e(hc('isshin.title')) ?></h2>
    <p class="lead"><?= e(hc('isshin.text')) ?></p>
    <ul class="isshin-list">
      <?php foreach (hc('isshin.items', []) as $it): ?><li><?= e($it) ?></li><?php endforeach; ?>
    </ul>
    <dl class="isshin-facts">
      <?php if (ISSHIN['hours'] !== ''): ?><div><dt class="label"><?= e(t('isshin_hours')) ?></dt><dd><?= e(ISSHIN['hours']) ?></dd></div><?php endif; ?>
      <?php if (ISSHIN['instagram'] !== ''): ?><div><dt class="label"><?= e(t('isshin_follow')) ?></dt><dd><?php
        $h = ltrim(ISSHIN['instagram'], '@');
        echo preg_match('/^[A-Za-z0-9._]+$/', $h) ? '<a href="https://www.instagram.com/' . e($h) . '/" target="_blank" rel="noopener">@' . e($h) . '</a>' : e(ISSHIN['instagram']);
      ?></dd></div><?php endif; ?>
    </dl>
    <p class="isshin-closing"><?= e(hc('isshin.closing')) ?></p>
    <p><a class="btn btn-dark" href="<?= e(url('isshin')) ?>"><?= e(t('isshin_cta')) ?></a></p>
  </div>
</div></section>
<?php endif; ?>

<!-- GROUPS & EVENTS -->
<section class="ev-band"><div class="container ev-band-in reveal">
  <div>
    <p class="label brass"><?= e(t('home_ev_eyebrow')) ?></p>
    <h2 class="h1"><?= e(t('home_ev_title')) ?></h2>
    <p class="lead"><?= e(t('home_ev_text')) ?></p>
  </div>
  <ul class="ev-band-list">
    <li><span lang="ja">宴</span><?= e(t('ev_group')) ?></li>
    <li><span lang="ja">貸切</span><?= e(t('ev_private')) ?></li>
    <li><span lang="ja">出前</span><?= e(t('ev_catering')) ?></li>
  </ul>
  <a class="btn btn-brass" href="<?= e(url('events')) ?>"><?= e(t('ev_cta')) ?></a>
</div></section>

<?php if (home_section('gallery')): $gal = array_slice((array)hc('gallery.images', []), 0, 6); ?>
<!-- GALLERY -->
<section class="section gallery-home"><div class="container">
  <div class="section-head section-head--row reveal">
    <div>
      <p class="label brass"><?= e(hc('gallery.eyebrow')) ?></p>
      <h2 class="h1"><?= e(hc('gallery.title')) ?></h2>
    </div>
    <a href="<?= e(url('gallery')) ?>" class="btn-text"><?= e(hc('gallery.link')) ?> <?= icon('arrow-r', 16) ?></a>
  </div>
  <div class="photo-grid reveal" data-lightbox>
    <?php foreach ($gal as $i => $g): ?>
      <button type="button" class="photo" data-src="<?= e(asset($g)) ?>" aria-label="<?= e(SITE['name']) ?> — photo <?= $i + 1 ?>"><img src="<?= e(asset($g)) ?>"<?= img_srcset($g, '(min-width: 900px) 25vw, 50vw') ?> alt="" loading="lazy"></button>
    <?php endforeach; ?>
  </div>
</div></section>
<?php endif; ?>

<?php if (home_section('cta')): ?>
<!-- BOOK -->
<section class="cta">
  <img class="cta-img" src="<?= e(asset(hc('cta.image'))) ?>"<?= img_srcset(hc('cta.image')) ?> alt="" loading="lazy">
  <div class="cta-shade" aria-hidden="true"></div>
  <div class="container cta-inner reveal">
    <?= mon(64, BRAND['brass'], BRAND['black'], '') ?>
    <h2 class="h1"><?= e(hc('cta.title')) ?></h2>
    <p><?= e(hc('cta.text')) ?></p>
    <div class="btn-row center">
      <a href="<?= e(RESERVATION_URL) ?>" target="_blank" rel="noopener" class="btn btn-brass"><?= e(t('book_table')) ?></a>
      <a href="<?= tel(SITE['phone1']) ?>" class="btn btn-line"><?= e(t('call_us')) ?> <?= e(SITE['phone1']) ?></a>
    </div>
  </div>
</section>
<?php endif; ?>

<script src="<?= BASE ?>/assets/site.js?v=<?= v('assets/site.js') ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
