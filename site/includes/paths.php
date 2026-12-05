<?php
/**
 * paths.php — where the site keeps its data (orders, menu edits, event requests, staff records).
 *
 * Safest: a folder called "nani-data" NEXT TO the web root (e.g. next to public_html on Hostinger),
 * so no web request can ever reach it, even if .htaccess is ignored. Create it once, writable by PHP:
 *     domains/naniantwerp.be/public_html      <- the site
 *     domains/naniantwerp.be/nani-data        <- create this (empty) folder
 * If that folder does not exist, the site falls back to site/data and site/staff/data inside the
 * web root, protected only by .htaccess (Admin → Overzicht then shows a warning).
 */
if (!defined('NANI_DATA')) {
    $__out = dirname(__DIR__, 2) . '/nani-data';
    define('NANI_DATA_OUTSIDE', is_dir($__out) && is_writable($__out));
    define('NANI_DATA', NANI_DATA_OUTSIDE ? $__out . '/site' : dirname(__DIR__) . '/data');
    define('NANI_STAFF_DATA', NANI_DATA_OUTSIDE ? $__out . '/staff' : dirname(__DIR__) . '/staff/data');
    foreach ([NANI_DATA, NANI_STAFF_DATA] as $__d) if (NANI_DATA_OUTSIDE && !is_dir($__d)) @mkdir($__d, 0750, true);
    unset($__out, $__d);
}
