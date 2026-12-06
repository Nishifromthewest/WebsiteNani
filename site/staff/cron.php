<?php
/**
 * staff/cron.php — call this every day from a cron job at your host, e.g. at 11:00:
 *   0 11 * * *  curl -s "https://naniantwerp.be/staff/cron.php?key=YOUR_CRON_KEY"
 * It sends the weekly report (Mondays, once a week), the daily stock mail (when set up) and runs the
 * data clean-up. Each part only acts once per period, so extra calls are harmless.
 * The key is in staff/includes/config.php (cron_key). Without a cron job both mails are still sent,
 * on the first visit to the staff platform after their time.
 */
require __DIR__ . '/includes/report.php';
header('Content-Type: text/plain; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
if (!hash_equals(STAFF['cron_key'], (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }
echo 'Weekrapport: ' . report_send(false) . "\n";   // last week's report, once per week
echo 'Voorraadmail: ' . stock_mail_send(false) . "\n";
require_once dirname(__DIR__) . '/includes/events-store.php'; require_once dirname(__DIR__) . '/includes/retention.php';
echo 'Bewaartermijnen: ' . json_encode(retention_maybe_run()) . "\n";
