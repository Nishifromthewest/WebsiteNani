<?php
/**
 * site.php — ALL restaurant settings, hardcoded.
 * There is no admin panel, database or JSON: to change anything, edit this file
 * (or the other files in /includes) and re-upload.
 *
 *   site.php            restaurant info, hours, colours, SEO, navigation
 *   home-content.php    homepage texts & images per language
 *   menu-data.php       the menu (Menu + Takeaway pages)
 *   gallery-data.php    gallery photos
 *   translations.php    short interface texts per language
 *   order-config.php    online ordering (types, delivery, coupons, e-mail texts)
 *   mail-config.php     Postmark e-mail settings (server-side only)
 */

date_default_timezone_set('Europe/Brussels');

// Fallback for PHP installs without the mbstring extension (e.g. a fresh Windows PHP).
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $length = null, $enc = null)
    {
        $chars = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode('', array_slice($chars, $start, $length));
    }
}

// ---------------------------------------------------------------------------
// RESTAURANT
// ---------------------------------------------------------------------------
const SITE = [
    'name'      => 'NANI',
    'full_name' => 'NANI Sushi & Izakaya',
    'tagline'   => '',             // per-language tagline lives in translations.php ('footer_tagline')
    'favicon'   => 'assets/brand/favicon.svg',
    'favicon_png' => 'assets/brand/favicon-48.png',
    'og_image'  => 'assets/brand/og-image.jpg',
    // phone1 = restaurant line (shown first), phone2 = owner / WhatsApp
    'phone1'    => '+32 3 345 00 45',
    'phone2'    => '+32 488 00 72 73',
    'email'     => 'nani.antwerp@gmail.com',
    'address'   => 'Gentplaats 3, 2000 Antwerpen',
    'company_no' => 'BE 1031.103.763',   // KBO/VAT number of NIS BV (legally required on the website)
    'area'      => 'Antwerpen Zuid',
    'map_link'  => 'https://maps.app.goo.gl/9AdtSeYe2Ei5xRMy6',
    // WhatsApp number used by "Order on WhatsApp" (digits only, no +)
    'whatsapp'  => '32488007273',
    'whatsapp_message' => 'Hi NANI, I would like to order: ',
];

// Reservations are handled by Zenchef — every "Book a Table" button goes here (new tab).
const RESERVATION_URL = 'https://bookings.zenchef.com/results?sdk=3&rid=383137&primaryColor=d9a55b';

// Zenchef floating widget (homepage only). OFF since 5 Dec 2026. It loads a third-party script that may set
// cookies, so when switched on it only loads after the visitor accepts it in the cookie banner (consent.php).
// Booking always works through RESERVATION_URL. Before switching on: update the cookies part of privacy.php.
const ZENCHEF_WIDGET_ON = false;
const RESERVATION_WIDGET_CODE = <<<'HTML'
<script>
  ;(function (d, s, id) {
    const el = d.getElementsByTagName(s)[0]
    if (d.getElementById(id) || el.parentNode == null) return
    var js = d.createElement(s)
    js.id = id
    js.src = 'https://sdk.zenchef.com/v1/sdk.min.js'
    el.parentNode.insertBefore(js, el)
  })(document, 'script', 'zenchef-sdk')
</script>
<div class="zc-widget-config"
   data-restaurant="383137"
   data-open="2000"
   data-primary-color="d9a55b"></div>
HTML;

// ---------------------------------------------------------------------------
// OPENING HOURS  (empty array = closed that day)
// ---------------------------------------------------------------------------
const HOURS = [
    'monday'    => [],                  // closed (the old CMS had a 17:00–23:00 slot saved but the day switched off)
    'tuesday'   => [['17:00', '22:00']],
    'wednesday' => [['17:00', '22:00']],
    'thursday'  => [['17:00', '22:00']],
    'friday'    => [['17:00', '22:00']],
    'saturday'  => [['17:00', '22:00']],
    'sunday'    => [['17:00', '22:00']],
];
// When this note is not empty it is shown INSTEAD of the hours table in the footer
// and in the mobile info box (the Contact page always shows the table).
// Short note shown under the hours table. Translated per language in translations.php ('hours_note'); '' = none.
const HOURS_NOTE = 'hours_note';

// Extra closed days (holidays, private events), 'YYYY-MM-DD' => note. The "open now" line respects them.
const CLOSED_DATES = [
    // '2026-12-24' => 'Christmas Eve',
];

// ---------------------------------------------------------------------------
// LOOK & FEEL
// ---------------------------------------------------------------------------
// The brandbook palette lives in includes/brand.php (BRAND) and assets/style.css. COLORS is still used by the e-mails.
const COLORS = ['primary' => '#5E3520', 'secondary' => '#D9A55B', 'dark' => '#141210', 'light' => '#EDE4D3', 'accent' => '#B0352B'];

// Social links — add a URL to show the icon (footer, mobile menu, contact page).
const SOCIAL = [
    'instagram'     => 'https://www.instagram.com/nani.antwerp/',
    'facebook'      => 'https://www.facebook.com/naniantwerp.be',
    // 'tripadvisor'   => 'https://www.tripadvisor.com/...',
    // 'google_review' => 'https://g.page/r/...',
];
const SOCIAL_ICONS = [
    'instagram' => 'fa-brands fa-instagram', 'facebook' => 'fa-brands fa-facebook-f', 'snapchat' => 'fa-brands fa-snapchat',
    'whatsapp' => 'fa-brands fa-whatsapp', 'tiktok' => 'fa-brands fa-tiktok', 'youtube' => 'fa-brands fa-youtube',
    'linkedin' => 'fa-brands fa-linkedin-in', 'google_review' => 'fa-brands fa-google',
    'tripadvisor' => 'fa-solid fa-link', 'takeaway' => 'fa-solid fa-link',
];

// ---------------------------------------------------------------------------
// SEO
// ---------------------------------------------------------------------------
const SEO = [
    // Per-language title and description: translations.php ('seo_title', 'seo_desc')
    'title'       => 'NANI Sushi & Izakaya | Antwerpen Zuid',
    'description' => 'Sushi, small plates and sake under the lanterns on Gentplaats, Antwerpen Zuid. Dine in, takeaway or order online. Halal and vegetarian options.',
    'keywords'    => 'sushi Antwerpen, izakaya Antwerpen, sushi Antwerpen Zuid, sushi takeaway Antwerpen, halal sushi Antwerpen, vegetarische sushi, sake Antwerpen, Japanse restaurant Antwerpen',
    'bing_verify' => 'D8E1F5D6246AC136240CC8C4289190BB',
    'google_verify' => '',
    'ga_id'       => '',   // e.g. 'G-XXXXXXX'. Loads only after consent (consent.php). Update privacy.php cookies part first.
];

// ---------------------------------------------------------------------------
// LANGUAGES & NAVIGATION
// ---------------------------------------------------------------------------
const LANGUAGES    = ['en' => 'English', 'nl' => 'Nederlands', 'fr' => 'Français'];
const DEFAULT_LANG = 'en';

// key => [translation key, fallback label]. 'reservation' links to RESERVATION_URL.
const NAV = [
    'menu'        => ['nav_menu', 'Menu'],
    'takeaway'    => ['nav_takeaway', 'Takeaway'],
    'order'       => ['nav_order', 'Order online'],     // hidden automatically when ORDER['enabled'] is false
    'events'      => ['nav_events', 'Groups & events'],
    'gallery'     => ['nav_gallery', 'Gallery'],         // footer only (see NAV_FOOTER_ONLY)
    'isshin'      => ['nav_isshin', 'ISSHIN'],          // isshin.php, the daytime kissaten
    'contact'     => ['nav_contact', 'Visit'],
];

// ---------------------------------------------------------------------------
// ISSHIN — the daytime coffee & kissaten inside NANI (soft launch).
// Fill these in when they are confirmed. Set a value to '' to hide that line on the site.
// ---------------------------------------------------------------------------
const ISSHIN = [
    'hours'     => '',        // e.g. 'Wed–Sun 08:30–16:00'
    'instagram' => '',       // e.g. '@isshin.antwerp' (without the URL)
];

const DAY_LABELS = ['monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday', 'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday'];
const DAY_SHORT  = ['monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed', 'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun'];

// ===========================================================================
// Rendering helpers (no data below this line)
// ===========================================================================
require __DIR__ . '/translations.php';
require __DIR__ . '/brand.php';
require_once __DIR__ . '/order-config.php';

// Shown in the footer but not in the top menu (keeps the top bar short).
const NAV_FOOTER_ONLY = ['gallery'];

/** Navigation entries that are currently switched on. */
function nav_items() { $n = NAV; if (!ORDER['enabled']) unset($n['order']); return $n; }

// Base path, so the site also works from a subfolder (e.g. /nani/).
$__root = str_replace('\\', '/', realpath(dirname(__DIR__)));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
define('BASE', ($__doc !== '' && strpos($__root, $__doc) === 0) ? rtrim(substr($__root, strlen($__doc)), '/') : '');

// Current language: /nl/page (via .htaccess) or ?lang=nl ; otherwise the default.
$__l = $_GET['lang'] ?? '';
define('LANG', isset(LANGUAGES[$__l]) ? $__l : DEFAULT_LANG);

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Interface text in the current language, falling back to English, then $default. */
function t($key, $default = null)
{
    global $T;
    return $T[LANG][$key] ?? $T['en'][$key] ?? ($default ?? $key);
}

/** Internal link: url('menu') -> /menu (default language) or /nl/menu. 'reservation' -> Zenchef. */
function url($page = '', $lang = null)
{
    $lang = $lang ?? LANG;
    $page = trim(preg_replace('/\.php$/', '', (string)$page), '/');
    if ($page === 'home' || $page === 'index') $page = '';
    if ($page === 'reservation') return RESERVATION_URL;
    $prefix = ($lang === DEFAULT_LANG) ? '' : '/' . $lang;
    $out = BASE . $prefix . ($page === '' ? '' : '/' . $page);
    return $out === '' ? '/' : $out;
}

/** Link attributes for a URL: external links open in a new tab. */
function link_attrs($href)
{
    return preg_match('#^https?://#', $href) ? ' target="_blank" rel="noopener"' : '';
}

/** Absolute, base-aware asset path. */
/**
 * srcset/sizes attributes for a photo in assets/images/, using the smaller copies in assets/images/w/
 * (name-640.webp, name-1200.webp; regenerate them when adding photos, see README). Phones then load
 * a 640 px image instead of the 2000 px original. Returns '' when no smaller copies exist.
 */
function img_srcset($path, $sizes = '100vw')
{
    if (!preg_match('#^assets/images/([^/]+)\.(webp|jpe?g|png)$#i', ltrim($path, '/'), $m)) return '';
    $set = [];
    foreach ([640, 1200] as $w) if (is_file(dirname(__DIR__) . "/assets/images/w/{$m[1]}-$w.webp")) $set[] = asset("assets/images/w/{$m[1]}-$w.webp") . " {$w}w";
    if (!$set) return '';
    $big = @getimagesize(dirname(__DIR__) . '/' . ltrim($path, '/'));
    $set[] = asset($path) . ' ' . ($big ? $big[0] : 2000) . 'w';
    return ' srcset="' . e(implode(', ', $set)) . '" sizes="' . e($sizes) . '"';
}

function asset($path)
{
    if ($path === '' || preg_match('#^(https?:)?//#', $path)) return $path;
    return BASE . '/' . ltrim($path, '/');
}

function site_host()
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}

/**
 * Test copy: on any address other than the real domain (e.g. test.naniantwerp.be or a Hostinger
 * preview address) the whole site tells search engines to stay away and shows a small "testversie" bar.
 */
const LIVE_HOSTS = ['naniantwerp.be', 'www.naniantwerp.be'];
function is_test_host() { return !in_array(strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '')), LIVE_HOSTS, true) && PHP_SAPI !== 'cli'; }
if (is_test_host() && !headers_sent()) header('X-Robots-Tag: noindex, nofollow');

function tel($n) { return 'tel:' . preg_replace('/\s/', '', $n); }

function whatsapp_url() { return 'https://wa.me/' . SITE['whatsapp'] . '?text=' . rawurlencode(SITE['whatsapp_message']); }

/** "17:00–22:00" or the translated "Closed". */
function hours_text($slots)
{
    if (!$slots) return t('closed', 'Closed');
    return implode(' & ', array_map(fn($s) => $s[0] . '–' . $s[1], $slots));
}

/**
 * Live status for the top bar and the homepage: "Open now · until 22:00", "Opens today at 17:00",
 * "Opens Tuesday at 17:00". Uses HOURS and CLOSED_DATES, Brussels time. Returns ['open' => bool, 'text' => string].
 */
function open_status($now = null)
{
    $now = $now ?? time();
    $L = [
        'en' => ['open' => 'Open now · until %s', 'today' => 'Opens today at %s', 'tomorrow' => 'Opens tomorrow at %s', 'day' => 'Opens %s at %s', 'closed' => 'Closed today'],
        'nl' => ['open' => 'Nu open · tot %s', 'today' => 'Vandaag open vanaf %s', 'tomorrow' => 'Morgen open vanaf %s', 'day' => 'Open %s vanaf %s', 'closed' => 'Vandaag gesloten'],
        'fr' => ['open' => 'Ouvert · jusqu’à %s', 'today' => 'Ouvre aujourd’hui à %s', 'tomorrow' => 'Ouvre demain à %s', 'day' => 'Ouvre %s à %s', 'closed' => 'Fermé aujourd’hui'],
    ][LANG] ?? null;
    $L = $L ?? ['open' => 'Open now · until %s', 'today' => 'Opens today at %s', 'tomorrow' => 'Opens tomorrow at %s', 'day' => 'Opens %s at %s', 'closed' => 'Closed today'];
    for ($i = 0; $i < 8; $i++) {
        $ts = strtotime("+$i day", $now); $date = date('Y-m-d', $ts); $day = strtolower(date('l', $ts));
        if (isset(CLOSED_DATES[$date])) continue;
        foreach (HOURS[$day] ?? [] as [$from, $to]) {
            $a = strtotime("$date $from"); $b = strtotime("$date $to"); if ($b <= $a) $b += 86400;
            if ($i === 0 && $now >= $a && $now < $b) return ['open' => true, 'text' => sprintf($L['open'], $to)];
            if ($a > $now) {
                if ($i === 0) return ['open' => false, 'text' => sprintf($L['today'], $from)];
                if ($i === 1) return ['open' => false, 'text' => sprintf($L['tomorrow'], $from)];
                return ['open' => false, 'text' => sprintf($L['day'], mb_strtolower(t('day_' . $day, ucfirst($day))), $from)];
            }
        }
    }
    return ['open' => false, 'text' => $L['closed']];
}

/** Homepage text for the current language (falls back to English). */
function hc($path, $default = '')
{
    global $HOME;
    $dig = function ($root) use ($path) {
        foreach (explode('.', $path) as $k) { if (!is_array($root) || !array_key_exists($k, $root)) return null; $root = $root[$k]; }
        return $root;
    };
    $v = $dig($HOME[LANG] ?? []);
    if ($v === null || $v === '') $v = $dig($HOME[DEFAULT_LANG] ?? []);
    return $v ?? $default;
}

function home_section($key) { global $HOME_SECTIONS; return !empty($HOME_SECTIONS[$key]); }

/** Cache-busting version for local files (changes only when the file changes). */
function v($path) { $f = dirname(__DIR__) . '/' . ltrim($path, '/'); return is_file($f) ? filemtime($f) : 1; }
