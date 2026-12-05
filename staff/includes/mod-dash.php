<?php
/**
 * mod-dash.php — owner dashboard: hours and staff cost per week, online orders, best sellers.
 * Hourly rates and (optionally) the weekly turnover from the cash register are entered by the admin
 * and stored in staff/data/dash.json.
 */
require_once dirname(__DIR__, 2) . '/includes/orders-store.php';

function dash_cfg() { return sd_read('dash.json', []) + ['rates' => [], 'turnover' => []]; }
function eurf($n) { return '€' . number_format((float)$n, 0, ',', '.'); }

function dash_handle($act)
{
    if ($act === 'dash_rates') {
        $rates = [];
        foreach (staff_users(false) as $id => $u) {
            $v = str_replace(',', '.', trim((string)($_POST['rate'][$id] ?? '')));
            if ($v !== '' && is_numeric($v) && $v >= 0 && $v < 200) $rates[$id] = round((float)$v, 2);
        }
        sd_update('dash.json', function ($d) use ($rates) { $d['rates'] = $rates; return $d; });
        flash('Uurlonen bewaard.'); return true;
    }
    if ($act === 'dash_turnover') {
        $w = (string)($_POST['week'] ?? ''); $v = str_replace(['.', ','], ['', '.'], trim((string)($_POST['turnover'] ?? '')));
        if (!valid_date($w) || ($v !== '' && !is_numeric($v))) { flash('Geef een bedrag zoals 8450.', 'err'); return true; }
        sd_update('dash.json', function ($d) use ($w, $v) { if ($v === '') unset($d['turnover'][$w]); else $d['turnover'][$w] = (float)$v; return $d; });
        flash('Omzet voor de week van ' . nl_date($w, false) . ' bewaard.'); return true;
    }
    return false;
}

function dash_bars($rows, $fmt, $label)
{
    // rows: [label => value]; one series, one hue, values labelled, hover via title.
    $max = max(1, max($rows ?: [0]));
    $h = '<div class="bars" role="img" aria-label="' . e($label) . '">';
    foreach ($rows as $k => $v) $h .= '<div class="bar-col" title="' . e($k . ': ' . $fmt($v)) . '"><span class="bar-val">' . e($fmt($v)) . '</span><span class="dbar" style="height:' . max(2, round($v / $max * 100)) . '%"></span><span class="bar-k">' . e($k) . '</span></div>';
    return $h . '</div>';
}

function dash_page()
{
    $cfg = dash_cfg(); $people = staff_users(false);
    $weeks = []; $ws0 = week_start();
    for ($i = 7; $i >= 0; $i--) $weeks[] = date('Y-m-d', strtotime($ws0 . " -$i weeks"));
    $orders = array_filter(orders_all(), fn($o) => $o['status'] !== 'cancelled');
    $rows = [];
    foreach ($weeks as $w) {
        $we = date('Y-m-d', strtotime($w . ' +7 days')); $h = hours_between($w, $we);
        $secs = 0; $cost = 0; $costKnown = true;
        foreach ($h as $uid => $x) { $secs += $x['total']; if (isset($cfg['rates'][$uid])) $cost += $x['total'] / 3600 * $cfg['rates'][$uid]; else $costKnown = false; }
        $wo = array_filter($orders, fn($o) => substr($o['datetime'], 0, 10) >= $w && substr($o['datetime'], 0, 10) < $we);
        $rows[$w] = ['secs' => $secs, 'cost' => $cost, 'cost_known' => $costKnown || !$secs, 'orders' => count($wo), 'online' => array_sum(array_column($wo, 'total')), 'turnover' => $cfg['turnover'][$w] ?? null, 'by' => $h];
    }
    $cur = $rows[$ws0]; $prev = $rows[$weeks[6]];
    echo '<h1 class="h">Dashboard</h1><p class="quiet">Week van ' . e(nl_date($ws0, false)) . ' tot vandaag. Uren tellen pas mee na uitklokken. Online omzet is enkel de website, niet de kassa of Uber Eats.</p>';
    $pct = ($cur['turnover'] && $cur['cost']) ? round($cur['cost'] / $cur['turnover'] * 100, 1) : null;
    echo '<div class="stats">'
       . '<div><span class="lbl">Uren deze week</span><strong>' . e(hm($cur['secs'])) . '</strong><span class="small quiet">vorige week ' . e(hm($prev['secs'])) . '</span></div>'
       . '<div><span class="lbl">Loonkost (bruto uurloon)</span><strong>' . ($cfg['rates'] ? eurf($cur['cost']) : '–') . '</strong><span class="small quiet">' . ($cfg['rates'] ? ($cur['cost_known'] ? 'vorige week ' . eurf($prev['cost']) : 'niet voor iedereen een uurloon') : 'vul hieronder de uurlonen in') . '</span></div>'
       . '<div><span class="lbl">Online bestellingen</span><strong>' . $cur['orders'] . '</strong><span class="small quiet">' . eurf($cur['online']) . ' · vorige week ' . $prev['orders'] . '</span></div>'
       . '<div><span class="lbl">Loonkost / omzet</span><strong>' . ($pct !== null ? str_replace('.', ',', (string)$pct) . '%' : '–') . '</strong><span class="small quiet">' . ($cur['turnover'] ? 'omzet ' . eurf($cur['turnover']) : 'vul de weekomzet van de kassa in') . '</span></div></div>';

    $lab = fn($w) => date('j/n', strtotime($w));
    echo '<div class="grid2"><section class="card"><h2 class="h2">Gewerkte uren per week</h2>' . dash_bars(array_combine(array_map($lab, $weeks), array_map(fn($r) => round($r['secs'] / 3600, 1), $rows)), fn($v) => str_replace('.', ',', (string)$v) . 'u', 'Gewerkte uren per week, laatste 8 weken') . '</section>'
       . '<section class="card"><h2 class="h2">Online omzet per week</h2>' . dash_bars(array_combine(array_map($lab, $weeks), array_column($rows, 'online')), fn($v) => eurf($v), 'Online omzet per week, laatste 8 weken') . '</section></div>';

    // table view
    echo '<section class="card scroll"><h2 class="h2">Per week</h2><table class="tbl"><thead><tr><th>Week van</th><th class="num">Uren</th><th class="num">Loonkost</th><th class="num">Online</th><th class="num">Bestellingen</th><th>Omzet kassa (invullen)</th><th class="num">Loonkost %</th></tr></thead><tbody>';
    foreach (array_reverse($rows, true) as $w => $r) {
        $p = ($r['turnover'] && $r['cost']) ? number_format($r['cost'] / $r['turnover'] * 100, 1, ',', '') . '%' : '–';
        echo '<tr><td>' . e(nl_date($w, false)) . '</td><td class="num">' . e(hm($r['secs'])) . '</td><td class="num">' . ($cfg['rates'] ? eurf($r['cost']) : '–') . '</td><td class="num">' . eurf($r['online']) . '</td><td class="num">' . $r['orders'] . '</td>'
           . '<td><form method="post" class="inline-row" action="' . e(self_url('admin.php', 'dashboard')) . '">' . csrf_field() . '<input type="hidden" name="act" value="dash_turnover"><input type="hidden" name="week" value="' . e($w) . '"><input class="in in-sm" name="turnover" value="' . e($r['turnover'] !== null ? number_format($r['turnover'], 0, '', '') : '') . '" inputmode="decimal" placeholder="€" aria-label="Omzet week ' . e($w) . '"><button class="btn btn-sm btn-line">OK</button></form></td><td class="num">' . $p . '</td></tr>';
    }
    echo '</tbody></table></section>';

    // per person this week + best sellers
    echo '<div class="grid2"><section class="card"><h2 class="h2">Deze week per persoon</h2><table class="tbl"><tbody>';
    foreach ($people as $id => $u) { $s = $cur['by'][$id]['total'] ?? 0; if (!$s && !$u['active']) continue; echo '<tr><td>' . e($u['name']) . '</td><td class="num">' . e(hm($s)) . '</td><td class="num">' . (isset($cfg['rates'][$id]) ? eurf($s / 3600 * $cfg['rates'][$id]) : '<span class="quiet">–</span>') . '</td></tr>'; }
    echo '</tbody></table></section>';
    $from = date('Y-m-d', strtotime('-30 days')); $cnt = [];
    foreach ($orders as $o) if (substr($o['datetime'], 0, 10) >= $from) foreach ($o['items'] as $it) { $k = $it['kitchen_name'] ?? $it['name']; $cnt[$k]['q'] = ($cnt[$k]['q'] ?? 0) + $it['qty']; $cnt[$k]['eur'] = ($cnt[$k]['eur'] ?? 0) + $it['qty'] * $it['price']; }
    uasort($cnt, fn($a, $b) => $b['q'] <=> $a['q']);
    echo '<section class="card"><h2 class="h2">Best verkocht online · 30 dagen</h2>';
    if (!$cnt) echo '<p class="quiet">Nog geen online bestellingen bewaard. Dit vult zich vanaf de eerste bestelling via de nieuwe website.</p>';
    else { echo '<table class="tbl"><tbody>'; foreach (array_slice($cnt, 0, 10, true) as $n => $c) echo '<tr><td>' . e($n) . '</td><td class="num">' . $c['q'] . '×</td><td class="num">' . eurf($c['eur']) . '</td></tr>'; echo '</tbody></table>'; }
    echo '</section></div>';

    // rates
    echo '<section class="card"><h2 class="h2">Uurlonen</h2><p class="small quiet">Bruto uurloon per medewerker, om de loonkost te schatten. Alleen jij ziet dit. Werkgeversbijdragen zitten er niet in.</p><form method="post" class="form" action="' . e(self_url('admin.php', 'dashboard')) . '">' . csrf_field() . '<input type="hidden" name="act" value="dash_rates"><div class="grid-form">';
    foreach ($people as $id => $u) echo '<label><span class="lbl">' . e($u['name']) . ' (€/u)</span><input class="in" name="rate[' . e($id) . ']" value="' . e(isset($cfg['rates'][$id]) ? number_format($cfg['rates'][$id], 2, ',', '') : '') . '" inputmode="decimal"></label>';
    echo '</div><button class="btn btn-brass">Bewaar uurlonen</button></form></section>';
}
