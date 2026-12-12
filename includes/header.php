<?php
/**
 * header.php — <head>, top bar, navigation and (homepage only) the mobile info box.
 * Each page sets $PAGE_KEY, $PAGE_TITLE and $PAGE_DESC before including this file.
 * Set $PAGE_THEME = 'paper' for pages on Canvas (menu, ordering); the default is Night Black.
 */
$pageKey   = $PAGE_KEY ?? 'home';
$pageSlug  = $PAGE_SLUG ?? ($pageKey === 'home' ? '' : $pageKey);
$title     = $PAGE_TITLE ?? t('seo_title', SEO['title']);
$desc      = $PAGE_DESC ?? t('seo_desc', SEO['description']);
$host      = site_host();
$canonical = $host . url($pageSlug);
$ogImage   = $host . asset(SITE['og_image']);
$theme     = $PAGE_THEME ?? 'night';

$schema = [
    '@context' => 'https://schema.org', '@type' => 'Restaurant', '@id' => $host . url('', DEFAULT_LANG) . '#restaurant',
    'name' => SITE['full_name'], 'inLanguage' => LANG, 'currenciesAccepted' => 'EUR', 'image' => $ogImage, 'servesCuisine' => ['Japanese', 'Sushi', 'Izakaya'], 'priceRange' => '€€',
    'telephone' => preg_replace('/\s/', '', SITE['phone1']),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Gentplaats 3', 'addressLocality' => 'Antwerpen', 'postalCode' => '2000', 'addressCountry' => 'BE'],
    'hasMap' => SITE['map_link'], 'url' => $host . url(''), 'email' => SITE['email'],
    'acceptsReservations' => true, 'menu' => $host . url('menu'), 'hasMenu' => $host . url('menu'),
];
if (SOCIAL) $schema['sameAs'] = array_values(SOCIAL);
$dayNames = ['monday'=>'Monday','tuesday'=>'Tuesday','wednesday'=>'Wednesday','thursday'=>'Thursday','friday'=>'Friday','saturday'=>'Saturday','sunday'=>'Sunday'];
foreach (HOURS as $d => $slots) foreach ($slots as $s)
    $schema['openingHoursSpecification'][] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $dayNames[$d], 'opens' => $s[0], 'closes' => $s[1]];

// "Tue–Sun 17:00–22:00" style summary for the top bar
$openDays = array_keys(array_filter(HOURS));
$slotsSame = count(array_unique(array_map(fn($d) => hours_text(HOURS[$d]), $openDays))) === 1;
$hoursShort = ($openDays && $slotsSame)
    ? mb_substr(t('day_' . $openDays[0]), 0, LANG === 'nl' ? 2 : 3) . '–' . mb_substr(t('day_' . end($openDays)), 0, LANG === 'nl' ? 2 : 3) . ' ' . hours_text(HOURS[$openDays[0]])
    : '';
?><!DOCTYPE html>
<html lang="<?= LANG ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.className+=' js';</script>
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="keywords" content="<?= e(SEO['keywords']) ?>">
<meta name="robots" content="<?= is_test_host() ? 'noindex, nofollow' : (!empty($PAGE_NOINDEX) ? 'noindex, follow' : 'index, follow') ?>">
<?php if (empty($PAGE_NOINDEX)): ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php foreach (LANGUAGES as $code => $_): ?>
<link rel="alternate" hreflang="<?= $code ?>" href="<?= e($host . url($pageSlug, $code)) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e($host . url($pageSlug, DEFAULT_LANG)) ?>">
<?php endif; ?>
<?php if (SEO['bing_verify']): ?><meta name="msvalidate.01" content="<?= e(SEO['bing_verify']) ?>" />
<?php endif; ?>
<?php if (SEO['google_verify']): ?><meta name="google-site-verification" content="<?= e(SEO['google_verify']) ?>">
<?php endif; ?>

<!-- Open Graph -->
<meta property="og:type" content="restaurant">
<meta property="og:site_name" content="<?= e(SITE['full_name']) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= ['en' => 'en_GB', 'nl' => 'nl_BE', 'fr' => 'fr_BE'][LANG] ?? LANG ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<link rel="icon" href="<?= e(asset(SITE['favicon'])) ?>" type="image/svg+xml">
<link rel="icon" href="<?= e(asset(SITE['favicon_png'])) ?>" type="image/png" sizes="48x48">
<link rel="manifest" href="<?= BASE ?>/manifest.webmanifest">
<meta name="theme-color" content="#141210">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="<?= e(SITE['name']) ?>">
<link rel="apple-touch-icon" href="<?= BASE ?>/assets/img/pwa/apple-touch-icon.png">
<link rel="preload" href="<?= BASE ?>/assets/fonts/jost-300-600-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= BASE ?>/assets/fonts/fonts.css?v=<?= v('assets/fonts/fonts.css') ?>">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css?v=<?= v('assets/style.css') ?>">
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
</head>
<body class="page-<?= e($pageKey) ?> theme-<?= e($theme) ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if (is_test_host() && $_SERVER['HTTP_HOST'] !== '127.0.0.1:8099'): ?><div class="test-bar" role="note">Testversie · niet de echte site · <?= e($_SERVER['HTTP_HOST']) ?></div><?php endif; ?>

<!-- TOP BAR -->
<div class="topbar" role="region" aria-label="<?= e(t('contact_us')) ?>">
  <div class="container">
    <div class="tb-info">
      <?php $tbOs = open_status(); ?><span class="tb-status"><span class="os-dot<?= $tbOs['open'] ? ' is-open' : '' ?>" aria-hidden="true"></span><?= e($tbOs['text']) ?></span><span class="tb-sep" aria-hidden="true">·</span>
      <?php if ($hoursShort): ?><span class="tb-hours"><?= e($hoursShort) ?></span><span class="tb-sep tb-hours" aria-hidden="true">·</span><?php endif; ?>
      <a href="<?= e(SITE['map_link']) ?>" target="_blank" rel="noopener" class="tb-addr"><?= e(SITE['address']) ?></a>
      <span class="tb-sep tb-addr" aria-hidden="true">·</span>
      <a href="<?= tel(SITE['phone1']) ?>"><?= e(SITE['phone1']) ?></a>
    </div>
    <nav class="langs" aria-label="<?= e(t('language')) ?>">
      <?php foreach (LANGUAGES as $code => $name): ?>
        <a href="<?= e(url($pageSlug, $code)) ?>" class="<?= $code === LANG ? 'active' : '' ?>" hreflang="<?= $code ?>" lang="<?= $code ?>" title="<?= e($name) ?>"<?= $code === LANG ? ' aria-current="true"' : '' ?>><?= $code ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</div>

<!-- NAVBAR -->
<header class="nav" id="nav"><div class="container">
  <a href="<?= e(url('')) ?>" class="brand" aria-label="<?= e(SITE['full_name']) ?> — <?= e(t('nav_home')) ?>"><?= nani_lockup(40) ?></a>
  <button class="burger" aria-label="<?= e(t('open_menu')) ?>" aria-controls="navmenu" aria-expanded="false" onclick="navOpen()"><?= icon('menu', 26) ?></button>
  <div class="nav-backdrop" id="navback" onclick="navClose()"></div>
  <nav class="nav-menu" id="navmenu" aria-label="Main">
    <div class="nav-menu-head">
      <?= nani_lockup(36, false) ?>
      <button class="nav-close" aria-label="<?= e(t('close_menu')) ?>" onclick="navClose()"><?= icon('close', 24) ?></button>
    </div>
    <ul>
      <?php foreach (nav_items() as $key => [$tk, $label]): if (in_array($key, NAV_FOOTER_ONLY, true)) continue; $href = url($key); ?>
        <li><a href="<?= e($href) ?>"<?= link_attrs($href) ?> class="<?= $key === $pageKey ? 'active' : '' ?>"<?= $key === $pageKey ? ' aria-current="page"' : '' ?>><?= e(t($tk, $label)) ?></a></li>
      <?php endforeach; ?>
    </ul>
    <a href="<?= e(RESERVATION_URL) ?>" target="_blank" rel="noopener" class="btn btn-brass nav-cta"><?= e(t('book_table')) ?></a>
    <div class="nav-menu-foot">
      <a href="<?= tel(SITE['phone1']) ?>"><?= icon('phone', 16) ?> <?= e(SITE['phone1']) ?></a>
      <a href="<?= e(SITE['map_link']) ?>" target="_blank" rel="noopener"><?= icon('pin', 16) ?> <?= e(SITE['address']) ?></a>
      <?php if (SOCIAL): ?>
      <div class="social-links">
        <?php foreach (SOCIAL as $k => $u): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= e(ucfirst(str_replace('_', ' ', $k))) ?></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </nav>
</div></header>
<script>
function navOpen(){document.getElementById('navmenu').classList.add('open');document.getElementById('navback').classList.add('show');document.querySelector('.burger').setAttribute('aria-expanded','true');document.body.style.overflow='hidden';}
function navClose(){document.getElementById('navmenu').classList.remove('open');document.getElementById('navback').classList.remove('show');document.querySelector('.burger').setAttribute('aria-expanded','false');document.body.style.overflow='';}
document.addEventListener('DOMContentLoaded',function(){
  document.querySelectorAll('#navmenu a').forEach(function(a){a.addEventListener('click',navClose);});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')navClose();});
});
(function(){var n=document.getElementById('nav');if(!n)return;addEventListener('scroll',function(){n.classList.toggle('scrolled',scrollY>12)},{passive:true});})();
</script>
<main id="main">
