<?php
// sitemap.xml (served via .htaccess) — every page in every language.
require __DIR__ . '/includes/site.php';
header('Content-Type: application/xml; charset=utf-8');
$host = site_host();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach (array_merge(['', 'menu', 'takeaway'], ORDER['enabled'] ? ['order'] : [], ['isshin', 'events', 'gallery', 'contact', 'privacy']) as $p) {
    echo '<url><loc>' . e($host . url($p, DEFAULT_LANG)) . "</loc>\n";
    foreach (LANGUAGES as $l => $_) echo '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . e($host . url($p, $l)) . "\"/>\n";
    echo '<xhtml:link rel="alternate" hreflang="x-default" href="' . e($host . url($p, DEFAULT_LANG)) . "\"/>\n";
    echo '<changefreq>weekly</changefreq><priority>' . ($p === '' ? '1.0' : '0.8') . "</priority></url>\n";
}
echo '</urlset>';
