<?php
/**
 * staff/cron.php — call this every Monday morning from a cron job at your host, e.g.
 *   0 7 * * 1  curl -s "https://naniantwerp.be/staff/cron.php?key=YOUR_CRON_KEY"
 * The key is in staff/includes/config.php (cron_key). Without a cron job the report is still sent:
 * on the first visit to the staff platform from Monday 07:00 on.
 */
require __DIR__ . '/includes/report.php';
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
if (!hash_equals(STAFF['cron_key'], (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }
echo 'Weekrapport: ' . report_send(false) . "\n";
require_once dirname(__DIR__) . '/includes/events-store.php'; require_once dirname(__DIR__) . '/includes/retention.php';
echo 'Bewaartermijnen: ' . json_encode(retention_maybe_run()) . "\n";
