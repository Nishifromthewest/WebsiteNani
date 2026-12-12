<?php
/**
 * mod-kitchen.php — Keuken (live board for online orders, for staff) and Bestellingen (history, admin).
 */
require_once dirname(__DIR__, 2) . '/includes/orders-store.php';
require_once dirname(__DIR__, 2) . '/includes/order-config.php';
require_once dirname(__DIR__, 2) . '/includes/order-lib.php';

function kitchen_handle($act, $isAdmin)
{
    if ($act !== 'order_status') return false;
    $id = (string)($_POST['order'] ?? ''); $st = (string)($_POST['status'] ?? '');
    $allowed = $isAdmin ? array_keys(ORDER_STATUSES) : ['accepted', 'ready', 'done'];
    $exists = false; foreach (orders_all() as $o) if ($o['id'] === $id) $exists = $o;
    if (!$exists || !in_array($st, $allowed, true)) { flash('Dat kan niet.', 'err'); return true; }
    if ($exists['status'] === $st) return true;
    kitchen_apply_status($exists, $st, current_user()['id']);
    flash($id . ': ' . strtolower(ORDER_STATUSES[$st]) . '.');
    return true;
}

/** Set an order's status (website kitchen screen or TableFlow). Returns false when nothing changed. */
function kitchen_apply_status(array $o, $st, $by)
{
    if (($o['status'] ?? '') === $st) return false;
    orders_set_status($o['id'], $st, $by);
    // After pickup/delivery: thank-you mail with the Google review ask (once, only when a review link is set)
    if ($st === 'done' && in_array($o['order_type'], ['takeaway', 'delivery'], true) && review_link() !== '' && empty($o['review_sent'])) {
        [$sub, $txt, $html] = order_thanks_email($o);
        if (postmark_send($o['email'], $sub, $txt, $html)) orders_append(['kind' => 'review', 'id' => $o['id'], 'at' => date('c')]);
    }
    return true;
}

function kitchen_card($o, $staffUrl)
{
    $next = ['new' => ['accepted', 'Aanvaarden'], 'accepted' => ['ready', 'Klaar'], 'ready' => ['done', 'Afgehaald']][$o['status']] ?? null;
    $h = '<article class="ko ko-' . e($o['status']) . '"><header class="ko-head"><div><strong>' . e(substr($o['id'], -5)) . '</strong> · ' . e($o['order_type_label']) . '</div><div class="ko-ready">klaar om <strong>' . e($o['ready_time']) . '</strong></div></header>'
       . '<p class="ko-who">' . e($o['name']) . ' · <a href="tel:' . e(preg_replace('/\s/', '', $o['phone'])) . '">' . e($o['phone']) . '</a> · besteld ' . e(substr($o['datetime'], 11, 5)) . '</p><ul class="ko-items">';
    foreach ($o['items'] as $it) $h .= '<li><span class="q">' . (int)$it['qty'] . '×</span> ' . e($it['kitchen_name'] ?? $it['name']) . '</li>';
    $h .= '</ul>';
    $sk = array_search($o['spicy_label'] ?? '', ORDER['spicy_levels'], true);
    if ($sk && $sk !== 'none') $h .= '<p class="ko-note">Pikant: ' . e(['medium' => 'medium', 'hot' => 'heet'][$sk] ?? $o['spicy_label']) . '</p>';
    if (!empty($o['instructions'])) $h .= '<p class="ko-note">“' . e($o['instructions']) . '”</p>';
    if ($o['order_type'] === 'delivery') $h .= '<p class="ko-note">Levering: ' . e(trim($o['address1'] . ' ' . $o['address2'] . ' ' . $o['postcode'])) . '</p>';
    $h .= '<footer class="ko-foot"><span>€' . number_format($o['total'], 2, ',', '') . '</span>'
        . '<button type="button" class="btn btn-sm btn-line js-print" data-id="' . e($o['id']) . '">' . (!empty($o['printed']) ? 'Opnieuw afdrukken' : 'Bon afdrukken') . '</button>';
    if ($next) $h .= '<form method="post" action="' . e($staffUrl) . '">' . csrf_field() . '<input type="hidden" name="act" value="order_status"><input type="hidden" name="order" value="' . e($o['id']) . '"><input type="hidden" name="status" value="' . $next[0] . '"><button class="btn ' . ($o['status'] === 'new' ? 'btn-brass' : 'btn-line') . '">' . $next[1] . '</button></form>';
    return $h . '</footer></article>';
}

function kitchen_board_html()
{
    $today = date('Y-m-d'); $url = self_url('index.php', 'keuken');
    $open = array_filter(orders_all(), fn($o) => in_array($o['status'], ['new', 'accepted', 'ready'], true) && substr($o['datetime'], 0, 10) >= date('Y-m-d', strtotime('-1 day')));
    $cols = ['new' => 'Nieuw', 'accepted' => 'In bereiding', 'ready' => 'Klaar om af te halen'];
    $h = '<div class="kboard">';
    foreach ($cols as $st => $label) {
        $list = array_reverse(array_filter($open, fn($o) => $o['status'] === $st));   // oldest first
        $h .= '<section class="kcol kcol-' . $st . '"><h2 class="lbl">' . e($label) . ' <span class="kcount">' . count($list) . '</span></h2>';
        if (!$list) $h .= '<p class="quiet small">Niets.</p>';
        foreach ($list as $o) $h .= kitchen_card($o, $url);
        $h .= '</section>';
    }
    $done = array_filter(orders_all(), fn($o) => substr($o['datetime'], 0, 10) === $today && $o['status'] === 'done');
    return $h . '</div><p class="small quiet">Vandaag afgehaald: ' . count($done) . ' · bijgewerkt ' . date('H:i:s') . '</p>';
}

function kitchen_new_count() { return count(array_filter(orders_all(), fn($o) => $o['status'] === 'new')); }

function kitchen_staff_page()
{
    if (!empty($_GET['json'])) {
        header('Content-Type: application/json');
        $unprinted = array_values(array_map(fn($o) => $o['id'], array_filter(orders_all(), fn($o) => $o['status'] === 'new' && empty($o['printed']))));
        echo json_encode(['html' => kitchen_board_html(), 'new' => kitchen_new_count(), 'unprinted' => $unprinted]);
        exit;
    }
    echo '<div class="khead"><h1 class="h">Keuken</h1><div class="row-actions"><button type="button" class="btn btn-line btn-sm" id="aut">Automatisch afdrukken: uit</button><button type="button" class="btn btn-line btn-sm" id="snd">Geluid aanzetten</button></div></div>'
       . '<p class="quiet small">Online bestellingen verschijnen hier vanzelf. Laat deze pagina open op de tablet in de keuken.</p>'
       . '<div id="kb">' . kitchen_board_html() . '</div>';
    $u = json_encode(self_url('index.php', 'keuken', ['json' => 1]));
    echo '<script>(function(){var on=false,ctx=null,last=' . kitchen_new_count() . ',b=document.getElementById("snd"),t=document.title;'
       . 'function beep(){if(!on||!ctx)return;[0,0.35,0.7].forEach(function(d){var o=ctx.createOscillator(),g=ctx.createGain();o.frequency.value=880;o.connect(g);g.connect(ctx.destination);g.gain.setValueAtTime(0.25,ctx.currentTime+d);g.gain.exponentialRampToValueAtTime(0.001,ctx.currentTime+d+0.3);o.start(ctx.currentTime+d);o.stop(ctx.currentTime+d+0.3);});}'
       . 'b.addEventListener("click",function(){ctx=ctx||new (window.AudioContext||window.webkitAudioContext)();on=!on;b.textContent=on?"Geluid staat aan":"Geluid aanzetten";b.classList.toggle("btn-brass",on);if(on)beep();});'
       . 'function poll(){fetch(' . $u . ',{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){document.getElementById("kb").innerHTML=d.html;'
       . 'if(d.new>last){beep();document.title="("+d.new+") Nieuwe bestelling";}else if(!d.new){document.title=t;}last=d.new;}).catch(function(){});}'
       . 'setInterval(poll,10000);})();</script>';
    $bon = json_encode(self_url('index.php', 'bon'));
    echo '<iframe id="bonframe" title="Bon" style="position:absolute;width:0;height:0;border:0;left:-9999px"></iframe><script>(function(){'
       . 'var KEY="nani_autoprint",b=document.getElementById("aut"),busy=false,q=[];function on(){try{return localStorage.getItem(KEY)==="1"}catch(e){return false}}'
       . 'function lab(){b.textContent="Automatisch afdrukken: "+(on()?"aan":"uit");b.classList.toggle("btn-brass",on());}lab();'
       . 'b.addEventListener("click",function(){try{localStorage.setItem(KEY,on()?"0":"1")}catch(e){}lab();});'
       . 'function next(){if(busy||!q.length)return;busy=true;var id=q.shift(),f=document.getElementById("bonframe");f.onload=function(){setTimeout(function(){busy=false;next();},2500);};f.src=' . $bon . '+"&id="+encodeURIComponent(id)+"&auto="+' . json_encode($_SESSION['csrf'] ?? '') . ';}'
       . 'window.naniPrint=function(id){q.push(id);next();};'
       . 'document.addEventListener("click",function(e){var t=e.target.closest(".js-print");if(t){naniPrint(t.dataset.id);}});'
       . 'var seen={};setInterval(function(){if(!on())return;fetch(' . json_encode(self_url('index.php', 'keuken', ['json' => 1])) . ',{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){(d.unprinted||[]).forEach(function(id){if(!seen[id]){seen[id]=1;naniPrint(id);}});}).catch(function(){});},10000);'
       . '})();</script>';
}

/* ------------------------------------------------------------- admin: history + daily totals */
/** Orderable dishes (online, not hidden) whose allergens nobody has checked yet. */
function ordering_unchecked_dishes()
{
    return array_values(array_filter(menu_items(), fn($i) => (!isset($i['online']) || $i['online']) && !in_array($i['id'], ORDER_HIDDEN_ITEMS, true) && empty($i['allergens_checked'])));
}
/** Admin → Bestellingen: switch online ordering on/off for the live site. */
function ordering_switch_card()
{
    $st = settings(); $on = !empty($st['online_ordering']); $todo = ordering_unchecked_dishes();
    echo '<section class="card"><h2 class="h2">Online bestellen</h2>';
    if (order_test_host()) echo '<p class="small quiet">Dit is een testversie: hier staat online bestellen altijd aan, ook buiten de openingsuren. De knop hieronder geldt voor naniantwerp.be.</p>';
    echo '<p>Op naniantwerp.be: ' . ($on ? '<span class="status st-ok">aan</span>' : '<span class="status st-nee">uit</span>') . '</p>';
    if ($todo && !$on) echo '<p class="small quiet">Kan pas aan als de allergenen van elk gerecht zijn nagekeken (wettelijk verplicht voor verkoop op afstand). Nog ' . count($todo) . ' te doen in <a href="' . e(self_url('admin.php', 'menu')) . '">Menu</a>.</p>';
    echo '<form method="post" action="' . e(self_url('admin.php', 'bestellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="ordering"><input type="hidden" name="on" value="' . ($on ? '' : '1') . '">'
       . '<button class="btn ' . ($on ? 'btn-line' : 'btn-brass') . ' btn-sm"' . ($todo && !$on ? ' disabled' : '') . '>' . ($on ? 'Zet online bestellen uit' : 'Zet online bestellen aan') . '</button></form></section>';
}

function kitchen_admin_page()
{
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-13 days')); $to = $_GET['to'] ?? date('Y-m-d');
    if (!valid_date($from)) $from = date('Y-m-d', strtotime('-13 days')); if (!valid_date($to)) $to = date('Y-m-d');
    $list = array_filter(orders_all(), fn($o) => substr($o['datetime'], 0, 10) >= $from && substr($o['datetime'], 0, 10) <= $to);
    echo '<h1 class="h">Bestellingen</h1><p class="quiet">Alle online bestellingen. De keuken volgt ze live via <strong>Keuken</strong> in het personeelsplatform. Geannuleerde bestellingen tellen niet mee.</p>';
    ordering_switch_card();
    if (empty(ORDER['kitchen_screen'])) echo '<p class="flash flash-warn">Het keukenscherm staat uit in includes/order-config.php (kitchen_screen): nieuwe bestellingen worden dan niet bewaard.</p>';
    echo '<form method="get" class="filters" action="' . e(self_url('admin.php')) . '"><input type="hidden" name="p" value="bestellingen"><label><span class="lbl">Van</span><input class="in" type="date" name="from" value="' . e($from) . '"></label><label><span class="lbl">Tot en met</span><input class="in" type="date" name="to" value="' . e($to) . '"></label><button class="btn btn-line btn-sm">Toon</button></form>';
    $days = [];
    foreach ($list as $o) { if ($o['status'] === 'cancelled') continue; $d = substr($o['datetime'], 0, 10); $days[$d]['n'] = ($days[$d]['n'] ?? 0) + 1; $days[$d]['sum'] = ($days[$d]['sum'] ?? 0) + $o['total']; }
    krsort($days);
    $tn = array_sum(array_column($days, 'n')); $ts = array_sum(array_column($days, 'sum'));
    echo '<div class="stats"><div><span class="lbl">Bestellingen</span><strong>' . $tn . '</strong></div><div><span class="lbl">Omzet online</span><strong>€' . number_format($ts, 2, ',', '.') . '</strong></div><div><span class="lbl">Gemiddeld</span><strong>€' . ($tn ? number_format($ts / $tn, 2, ',', '.') : '0,00') . '</strong></div></div>';
    echo '<section class="card"><h2 class="h2">Per dag</h2>';
    if (!$days) echo '<p class="quiet">Geen bestellingen in deze periode.</p>';
    else { echo '<table class="tbl"><thead><tr><th>Dag</th><th class="num">Bestellingen</th><th class="num">Totaal</th></tr></thead><tbody>'; foreach ($days as $d => $v) echo '<tr><td>' . e(nl_date($d)) . '</td><td class="num">' . $v['n'] . '</td><td class="num">€' . number_format($v['sum'], 2, ',', '.') . '</td></tr>'; echo '</tbody></table>'; }
    echo '</section><section class="card scroll"><h2 class="h2">Alle bestellingen</h2><table class="tbl"><thead><tr><th>Wanneer</th><th>Nr.</th><th>Klant</th><th>Soort</th><th>Gerechten</th><th class="num">Totaal</th><th>Status</th><th></th></tr></thead><tbody>';
    if (!$list) echo '<tr><td colspan="8" class="quiet">Geen bestellingen.</td></tr>';
    foreach ($list as $o) {
        $items = implode(', ', array_map(fn($i) => $i['qty'] . '× ' . ($i['kitchen_name'] ?? $i['name']), $o['items']));
        $hist = implode(' → ', array_map(fn($x) => ORDER_STATUSES[$x['status']] . ' ' . hhmm($x['at']) . (($x['by'] ?? '') && $x['by'] !== 'website' ? ' (' . user_name($x['by']) . ')' : ''), $o['history']));
        echo '<tr class="' . ($o['status'] === 'cancelled' ? 'void' : '') . '"><td>' . e(nl_short($o['datetime']) . ' ' . substr($o['datetime'], 11, 5)) . '</td><td class="small">' . e($o['id']) . '</td><td>' . e($o['name']) . '<br><span class="small quiet">' . e($o['phone']) . '</span></td><td>' . e($o['order_type_label']) . '</td>'
           . '<td class="small">' . e($items) . '</td><td class="num">€' . number_format($o['total'], 2, ',', '.') . '</td><td><span class="status st-' . ($o['status'] === 'done' ? 'ok' : ($o['status'] === 'cancelled' ? 'nee' : 'open')) . '">' . e(ORDER_STATUSES[$o['status']]) . '</span><br><span class="small quiet">' . e($hist) . '</span></td><td>';
        if (!in_array($o['status'], ['done', 'cancelled'], true)) echo '<form method="post" action="' . e(self_url('admin.php', 'bestellingen', ['from' => $from, 'to' => $to])) . '" data-confirm="Bestelling ' . e($o['id']) . ' annuleren?">' . csrf_field() . '<input type="hidden" name="act" value="order_status"><input type="hidden" name="order" value="' . e($o['id']) . '"><input type="hidden" name="status" value="cancelled"><button class="btn btn-sm btn-line">Annuleer</button></form>';
        echo '</td></tr>';
    }
    echo '</tbody></table></section>';
}


/** 80 mm kitchen ticket (index.php?p=bon&id=…). With auto=1 it prints itself and is logged as printed. */
function kitchen_ticket_page()
{
    $id = (string)($_GET['id'] ?? ''); $o = null;
    foreach (orders_all() as $x) if ($x['id'] === $id) $o = $x;
    header('Content-Type: text/html; charset=utf-8');
    if (!$o) { http_response_code(404); echo 'Bestelling niet gevonden'; exit; }
    if (!empty($_GET['auto']) && hash_equals($_SESSION['csrf'] ?? '', (string)$_GET['auto'])) orders_mark_printed($o['id'], current_user()['id'] ?? '?');
    $sk = array_search($o['spicy_label'] ?? '', ORDER['spicy_levels'], true);
    echo '<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><title>Bon ' . e($o['id']) . '</title><style>'
       . '@page{size:80mm auto;margin:3mm}*{box-sizing:border-box}body{margin:0;width:74mm;font:14px/1.3 Arial,Helvetica,sans-serif;color:#000}'
       . 'h1{font-size:22px;margin:0}.big{font-size:30px;font-weight:700;letter-spacing:1px}.c{text-align:center}.r{display:flex;justify-content:space-between;gap:6px}'
       . 'hr{border:0;border-top:1px dashed #000;margin:6px 0}table{width:100%;border-collapse:collapse}td{padding:3px 0;vertical-align:top;font-size:17px}td.q{width:12mm;font-weight:700}'
       . '.note{border:2px solid #000;padding:4px;margin:6px 0;font-weight:700;font-size:15px}.s{font-size:12px}</style></head><body>'
       . '<div class="c"><h1>NANI</h1><div class="s">online bestelling</div><div class="big">' . e(substr($o['id'], -5)) . '</div>'
       . '<div style="font-size:18px;font-weight:700">' . e(strtoupper(['takeaway' => 'Afhalen', 'delivery' => 'Levering', 'eatin' => 'Ter plaatse'][$o['order_type']] ?? $o['order_type_label'])) . '</div></div><hr>'
       . '<div class="r"><span>Besteld ' . e(substr($o['datetime'], 11, 5)) . '</span><strong style="font-size:18px">Klaar ' . e($o['ready_time']) . '</strong></div>'
       . '<div>' . e($o['name']) . ' · ' . e($o['phone']) . '</div><hr><table>';
    foreach ($o['items'] as $it) echo '<tr><td class="q">' . (int)$it['qty'] . '×</td><td>' . e($it['kitchen_name'] ?? $it['name']) . '</td></tr>';
    echo '</table><hr>';
    if ($sk && $sk !== 'none') echo '<div class="note">PIKANT: ' . e(strtoupper(['medium' => 'medium', 'hot' => 'heet'][$sk] ?? $sk)) . '</div>';
    if (!empty($o['instructions'])) echo '<div class="note">' . e($o['instructions']) . '</div>';
    if ($o['order_type'] === 'delivery') echo '<div class="note">' . e(trim($o['address1'] . ' ' . $o['address2'] . ' ' . $o['postcode'])) . '</div>';
    echo '<div class="r"><span>Totaal</span><strong>€' . number_format($o['total'], 2, ',', '') . '</strong></div><div class="s c" style="margin-top:6px">' . e($o['id']) . ' · ' . date('d/m H:i') . '</div>'
       . (!empty($_GET['auto']) ? '<script>window.onload=function(){window.focus();window.print();};</script>' : '<script>window.onload=function(){window.print();};</script>')
       . '</body></html>';
    exit;
}
