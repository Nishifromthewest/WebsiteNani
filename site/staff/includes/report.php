<?php
/**
 * report.php — weekly report for the owner, e-mailed every Monday about the previous week (Mon–Sun).
 * Sent by staff/cron.php (cron job at the host) or, as a fallback, by the first staff/admin page view
 * after Monday 07:00. Sent at most once per week.
 */
require_once __DIR__ . '/core.php';
foreach (['menu', 'kitchen', 'haccp', 'stock', 'dash', 'events'] as $__m) require_once __DIR__ . '/mod-' . $__m . '.php';

function report_recipient() { $s = settings(); return trim((string)($s['report_email'] ?? '')) ?: SITE['email']; }

/** [subject, text, html] for the week starting $ws (Monday). */
function report_build($ws)
{
    $we = date('Y-m-d', strtotime($ws . ' +7 days')); $last = date('Y-m-d', strtotime($we . ' -1 day'));
    $cfg = dash_cfg(); $people = staff_users(false); $h = hours_between($ws, $we);
    $rows = []; $tot = 0; $cost = 0; $costAll = true;
    foreach ($people as $id => $u) { $s = $h[$id]['total'] ?? 0; if (!$s && !$u['active']) continue; $tot += $s;
        $c = isset($cfg['rates'][$id]) ? $s / 3600 * $cfg['rates'][$id] : null; if ($c === null && $s) $costAll = false; $cost += $c ?? 0;
        $rows[] = [$u['name'], hm($s), $c === null ? '–' : eurf($c)]; }
    $orders = array_filter(orders_all(), fn($o) => $o['status'] !== 'cancelled' && substr($o['datetime'], 0, 10) >= $ws && substr($o['datetime'], 0, 10) < $we);
    $online = array_sum(array_column($orders, 'total'));
    $cnt = []; foreach ($orders as $o) foreach ($o['items'] as $it) { $k = $it['kitchen_name'] ?? $it['name']; $cnt[$k] = ($cnt[$k] ?? 0) + $it['qty']; } arsort($cnt);
    // HACCP: open days without checklists, out-of-range temperatures
    $hc = haccp_cfg(); $all = array_filter(haccp_rows(), fn($r) => !$r['void']); $miss = []; $bad = 0;
    for ($d = $ws; $d < $we; $d = date('Y-m-d', strtotime($d . ' +1 day'))) {
        if (empty(HOURS[strtolower(date('l', strtotime($d)))])) continue;
        $day = array_filter($all, fn($r) => substr($r['at'], 0, 10) === $d);
        foreach ($hc['lists'] as $k => $l) if (!array_filter($day, fn($r) => $r['kind'] === 'checklist' && $r['list'] === $k)) $miss[] = nl_short($d) . ' ' . strtolower($l['name']);
        if (!array_filter($day, fn($r) => $r['kind'] === 'temp')) $miss[] = nl_short($d) . ' temperaturen';
        $bad += count(array_filter($day, fn($r) => $r['kind'] === 'temp' && !$r['ok']));
    }
    $openReq = count(array_filter(requests_all(), fn($r) => $r['status'] === 'open'));
    $newEv = count(array_filter(events_all(), fn($e) => in_array($e['status'], ['new', 'talk'], true)));
    $stale = []; foreach (clock_periods() as $uid => $list) foreach ($list as $p) if (stale($p)) $stale[] = user_name($uid);
    $noAl = count(array_filter(menu_items(), fn($i) => empty($i['allergens_checked'])));
    $low = array_filter(stock_data()['items'], fn($i) => $i['status'] !== 'ok');

    $subject = 'NANI weekrapport · ' . nl_date($ws, false) . ' – ' . nl_date($last, false);
    $L = []; // [title, [[label, value], ...]]
    $L[] = ['Uren en loonkost', array_merge(array_map(fn($r) => [$r[0], $r[1] . ($cfg['rates'] ? ' · ' . $r[2] : '')], $rows), [['Totaal', hm($tot) . ($cfg['rates'] ? ' · ' . eurf($cost) . ($costAll ? '' : ' (niet iedereen heeft een uurloon)') : '')]])];
    if (isset($cfg['turnover'][$ws]) && $cost) $L[0][1][] = ['Loonkost / omzet kassa', number_format($cost / $cfg['turnover'][$ws] * 100, 1, ',', '') . '%'];
    $L[] = ['Online bestellingen', [['Aantal', (string)count($orders)], ['Omzet online', eurf($online)], ['Meest besteld', $cnt ? implode(', ', array_map(fn($k, $v) => "$k ($v×)", array_slice(array_keys($cnt), 0, 5), array_slice(array_values($cnt), 0, 5))) : '–']]];
    $L[] = ['HACCP', [['Ontbreekt', $miss ? implode('; ', $miss) : 'Niets, alles ingevuld'], ['Temperatuur buiten norm', (string)$bad]]];
    $todo = [];
    if ($openReq) $todo[] = ['Aanvragen personeel', $openReq . ' open'];
    if ($newEv) $todo[] = ['Groepen & events', $newEv . ' open'];
    if ($stale) $todo[] = ['Vergeten uit te klokken', implode(', ', array_unique($stale))];
    if ($noAl) $todo[] = ['Allergenen nog na te kijken', $noAl . ' gerechten'];
    if ($low) $todo[] = ['Voorraad bijna op / op', implode(', ', array_map(fn($i) => $i['name'], $low))];
    $L[] = ['Te doen', $todo ?: [['Alles', 'in orde']]];

    $text = $subject . "\n\n";
    foreach ($L as [$t, $items]) { $text .= strtoupper($t) . "\n"; foreach ($items as [$a, $b]) $text .= "- $a: $b\n"; $text .= "\n"; }
    $admin = site_host() . BASE . '/staff/admin.php';
    $text .= "Alles in detail: $admin\n";
    $html = '<!DOCTYPE html><html><body style="margin:0;background:#EDE4D3;font-family:Arial,Helvetica,sans-serif"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">'
          . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff">'
          . '<tr><td style="background:#141210;padding:24px 28px;color:#D9A55B;font-size:20px;letter-spacing:.16em">NANI <span style="color:#EDE4D3;font-size:12px;letter-spacing:.24em">WEEKRAPPORT</span><div style="color:#B8A68C;font-size:13px;letter-spacing:0;margin-top:6px">' . e(nl_date($ws, false) . ' – ' . nl_date($last, false)) . '</div></td></tr>';
    foreach ($L as [$t, $items]) {
        $html .= '<tr><td style="padding:20px 28px 4px"><div style="font-size:12px;letter-spacing:.2em;text-transform:uppercase;color:#B0352B;margin-bottom:8px">' . e($t) . '</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
        foreach ($items as [$a, $b]) $html .= '<tr><td style="padding:7px 0;border-bottom:1px solid #eee;font-size:14px;color:#5E5040;width:42%;vertical-align:top">' . e($a) . '</td><td style="padding:7px 0;border-bottom:1px solid #eee;font-size:14px;color:#141210;vertical-align:top">' . e($b) . '</td></tr>';
        $html .= '</table></td></tr>';
    }
    $html .= '<tr><td style="padding:22px 28px 28px"><a href="' . e($admin) . '" style="display:inline-block;background:#D9A55B;color:#141210;text-decoration:none;font-size:13px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:11px 20px">Open de admin</a></td></tr></table></td></tr></table></body></html>';
    return [$subject, $text, $html];
}

/** Send the report for last week if it has not been sent yet. $force = send now (test). Returns status text. */
function report_send($force = false)
{
    require_once dirname(__DIR__, 2) . '/includes/order-lib.php';
    $ws = date('Y-m-d', strtotime(week_start() . ' -7 days'));
    $s = settings();
    if (!$force && ($s['report_sent'] ?? '') === $ws) return 'al verstuurd';
    if (!$force && !empty($s['report_off'])) return 'uitgeschakeld';
    // claim the week first, so two page views at once do not send it twice
    if (!$force) sd_update('settings.json', function ($x) use ($ws) { $x['report_sent'] = $ws; return $x; });
    [$sub, $txt, $html] = report_build($ws);
    $ok = postmark_send(report_recipient(), $sub, $txt, $html);
    sd_update('settings.json', function ($x) use ($ok, $ws, $force) { $x['report_log'][] = ['at' => date('c'), 'week' => $ws, 'ok' => $ok, 'test' => $force]; $x['report_log'] = array_slice($x['report_log'], -20); if (!$ok && !$force) { unset($x['report_sent']); $x['report_retry'] = time() + 3600; } return $x; });
    return $ok ? 'verstuurd naar ' . report_recipient() : 'versturen mislukt: ' . (postmark_last_error() ?: 'onbekende fout');
}

/** Fallback trigger: first staff/admin page view from Monday 07:00 on. */
function report_maybe_send()
{
    $ws = date('Y-m-d', strtotime(week_start() . ' -7 days'));
    $s = settings();
    if (($s['report_sent'] ?? '') === $ws || !empty($s['report_off'])) return;
    if (($s['report_retry'] ?? 0) > time()) return;   // last attempt failed: try again in an hour, not on every page view
    // Only from Monday 07:00 of the following week onwards (also catches up later in the week)
    if (time() < strtotime(week_start() . ' 07:00')) return;
    report_send(false);
}
