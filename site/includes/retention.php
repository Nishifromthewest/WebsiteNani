<?php
/**
 * retention.php — deletes personal data the privacy notice promises not to keep (GDPR storage limitation).
 *   - Takeaway orders older than ORDER_CONTACT_DAYS: name, phone, e-mail, address and note are wiped.
 *     Order number, date, items and totals stay (bookkeeping).
 *   - Event requests older than EVENT_KEEP_DAYS that did not become a booking (status not 'ok'): deleted.
 *   - Mail log lines older than ORDER_CONTACT_DAYS: deleted (they contain e-mail addresses).
 * Runs at most once a day, triggered from the staff platform and the weekly cron.
 * Periods match privacy.php. Change both together (and confirm with the accountant).
 */
require_once __DIR__ . '/paths.php';
const ORDER_CONTACT_DAYS = 183;   // about 6 months
const EVENT_KEEP_DAYS    = 365;   // 12 months

function retention_run()
{
    $data = NANI_DATA;
    $cut = time() - ORDER_CONTACT_DAYS * 86400;
    $wiped = 0; $evDel = 0; $logDel = 0;

    // 1) orders.jsonl: build the new file, write it to a temp file and rename it over the old one,
    //    all under the orders lock (appends wait for it). A crash leaves the old file intact.
    $f = $data . '/orders.jsonl';
    if (is_file($f)) {
        $lk = nani_lock($f);
        $out = ''; $changed = false;
        foreach ((array)file($f) as $line) {
            $r = json_decode($line, true);
            if (is_array($r) && ($r['kind'] ?? '') === 'order' && empty($r['wiped'])
                && strtotime($r['logged'] ?? $r['datetime'] ?? 'now') < $cut) {
                foreach (['name' => '(gewist)', 'phone' => '', 'email' => '', 'address1' => '', 'address2' => '', 'postcode' => '', 'instructions' => ''] as $k => $v)
                    if (array_key_exists($k, $r)) $r[$k] = $v;
                $r['wiped'] = date('c'); $wiped++; $changed = true;
                $line = json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            }
            $out .= $line;
        }
        if ($changed && !nani_write_atomic($f, $out)) $wiped = 0;
        nani_unlock($lk);
    }

    // 2) event requests
    if (function_exists('events_update')) {
        $evCut = time() - EVENT_KEEP_DAYS * 86400;
        events_update(function ($d) use ($evCut, &$evDel) {
            $keep = array_values(array_filter($d, fn($e) => ($e['status'] ?? '') === 'ok' || strtotime($e['created'] ?? 'now') >= $evCut));
            $evDel = count($d) - count($keep);
            return $keep;
        });
    }

    // 3) mail log
    $f = $data . '/mail-log.jsonl';
    if (is_file($f)) {
        $lk = nani_lock($f);
        $lines = file($f); $keep = [];
        foreach ($lines as $l) { $r = json_decode($l, true); if (is_array($r) && strtotime($r['at'] ?? 'now') < $cut) { $logDel++; continue; } $keep[] = $l; }
        if ($logDel && !nani_write_atomic($f, implode('', $keep))) $logDel = 0;
        nani_unlock($lk);
    }
    return ['orders_wiped' => $wiped, 'events_deleted' => $evDel, 'maillog_deleted' => $logDel];
}

/** Once a day at most (tracked in data/retention.json). */
function retention_maybe_run()
{
    $stamp = NANI_DATA . '/retention.json';
    $last = json_decode((string)@file_get_contents($stamp), true);
    if (($last['day'] ?? '') === date('Y-m-d')) return null;
    $res = retention_run();
    @file_put_contents($stamp, json_encode(['day' => date('Y-m-d'), 'at' => date('c')] + $res), LOCK_EX);
    return $res;
}
