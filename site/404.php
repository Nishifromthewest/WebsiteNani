<?php
/** 404.php — page not found (served by .htaccess ErrorDocument and by dev-router.php). */
require __DIR__ . '/includes/site.php';
http_response_code(404);
$T404 = [
  'en' => ['Not on the menu.', 'This page does not exist, or it moved when the site was renewed.', 'Back to the start', 'See the menu'],
  'nl' => ['Staat niet op de kaart.', 'Deze pagina bestaat niet, of ze is verhuisd toen de site vernieuwd werd.', 'Terug naar het begin', 'Bekijk de kaart'],
  'fr' => ['Pas à la carte.', 'Cette page n’existe pas, ou elle a changé d’adresse avec le nouveau site.', 'Retour à l’accueil', 'Voir la carte'],
];
[$h, $sub, $home, $menu] = $T404[LANG] ?? $T404['en'];
$PAGE_KEY   = '404';
$PAGE_TITLE = $h . ' | ' . SITE['full_name'];
$PAGE_DESC  = $sub;
$PAGE_NOINDEX = true;
require __DIR__ . '/includes/header.php';
echo page_head('なに · 404', $h, $sub,
    '<div class="btn-row"><a href="' . e(url('')) . '" class="btn btn-brass">' . e($home) . '</a>'
    . '<a href="' . e(url('menu')) . '" class="btn btn-line">' . e($menu) . '</a></div>');
require __DIR__ . '/includes/footer.php';
