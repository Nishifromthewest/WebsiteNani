<?php
// /review: short link for table cards and receipts (QR in assets/qr/review.svg points here).
// Goes to the Google review page set in Admin → Wifi & instellingen (or SOCIAL['google_review']),
// otherwise to the Google Maps listing, so the printed QR never breaks.
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/order-lib.php';
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
header('Location: ' . (review_link() ?: SITE['map_link']), true, 302);
exit;
