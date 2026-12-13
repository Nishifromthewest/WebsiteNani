<?php
/**
 * mod-app.php — the staff platform as a phone app, plus "Te doen vandaag".
 *  - app_head(): manifest + iOS tags, so /staff can be put on the home screen (Android and iPhone).
 *  - app_foot(): registers staff/sw.js (offline page only, never caches staff data) and the install button.
 *  - today_todo(): one list of open tasks for today, shown on Vandaag (staff) and Overzicht (admin).
 * Needs the other modules (haccp, kitchen, stock, menu) to be loaded first.
 */

function app_head()
{
    return '<link rel="manifest" href="' . BASE . '/staff/app.webmanifest">'
         . '<link rel="apple-touch-icon" href="' . BASE . '/assets/img/pwa/apple-touch-icon.png">'
         . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">'
         . '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="apple-mobile-web-app-title" content="NANI team">';
}

function app_foot()
{
    $nav = $GLOBALS['APP_NAV'] ?? ['role' => 'staff', 'tabs' => [], 'active' => ''];
    $isAdmin = $nav['role'] === 'admin'; $script = $isAdmin ? 'admin.php' : 'index.php';
    $sw = json_encode(BASE . '/staff/sw.js'); $scope = json_encode(BASE . '/staff/');
    $h = '';
    if ($nav['tabs']) {
        $h .= app_bottom_nav($nav['tabs'], $nav['active'], $script, $isAdmin);
        $h .= '<div class="app-toast" id="app-toast" role="status" aria-live="polite" hidden></div>';
    }
    $h .= '<script>(function(){'
        . 'if("serviceWorker" in navigator){navigator.serviceWorker.register(' . $sw . ',{scope:' . $scope . '}).catch(function(){});}'
        // install card
        . 'var box=document.getElementById("app-install");if(box){'
        . 'var standalone=window.matchMedia("(display-mode: standalone)").matches||navigator.standalone;'
        . 'if(standalone||localStorage.getItem("nani-app-hide")){box.remove();}else{'
        . 'var ios=/iphone|ipad|ipod/i.test(navigator.userAgent),btn=box.querySelector("[data-install]"),tip=box.querySelector("[data-ios]"),ev=null;'
        . 'if(ios){tip.hidden=false;box.hidden=false;}'
        . 'window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();ev=e;btn.hidden=false;box.hidden=false;});'
        . 'btn.addEventListener("click",function(){if(!ev)return;ev.prompt();ev.userChoice.then(function(){box.remove();});});'
        . 'box.querySelector("[data-hide]").addEventListener("click",function(){localStorage.setItem("nani-app-hide","1");box.remove();});}}';
    if ($nav['tabs']) {
        // live badges: poll the status endpoint every 30 s while the app is visible
        $h .= 'var url=' . json_encode(self_url($script, 'status')) . ',lastOrders=null,toast=document.getElementById("app-toast"),tt;'
            . 'function show(msg){toast.textContent=msg;toast.hidden=false;clearTimeout(tt);tt=setTimeout(function(){toast.hidden=true;},6000);if(navigator.vibrate)navigator.vibrate([120,60,120]);}'
            . 'function paint(d){document.querySelectorAll("[data-tab]").forEach(function(a){var n=d.badges[a.dataset.tab]||0,b=a.querySelector(".tab-badge");'
            . 'if(n){if(!b){b=document.createElement("span");b.className="tab-badge";a.appendChild(b);}b.textContent=n;}else if(b){b.remove();}});'
            . 'var more=document.querySelector("[data-more-badge]");if(more){var m=0;document.querySelectorAll(".app-sheet [data-tab]").forEach(function(a){m+=d.badges[a.dataset.tab]||0;});more.textContent=m||"";more.hidden=!m;}'
            . 'if("setAppBadge" in navigator){d.open?navigator.setAppBadge(d.open).catch(function(){}):navigator.clearAppBadge().catch(function(){});}'
            . 'if(lastOrders!==null&&d.orders>lastOrders)show(d.orders-lastOrders===1?"Nieuwe online bestelling.":(d.orders-lastOrders)+" nieuwe online bestellingen.");lastOrders=d.orders;}'
            . 'function poll(){if(document.hidden)return;fetch(url,{credentials:"same-origin",cache:"no-store"}).then(function(r){return r.ok?r.json():null}).then(function(d){if(d)paint(d);}).catch(function(){});}'
            . 'poll();setInterval(poll,30000);document.addEventListener("visibilitychange",poll);'
            // "Meer" sheet
            . 'var mb=document.querySelector("[data-more]"),sh=document.querySelector(".app-sheet");if(mb&&sh){mb.addEventListener("click",function(){var o=sh.hidden;sh.hidden=!o;mb.setAttribute("aria-expanded",o);});'
            . 'document.addEventListener("keydown",function(e){if(e.key==="Escape"){sh.hidden=true;mb.setAttribute("aria-expanded","false");}});}';
    }
    return $h . '})();</script>';
}

/** Bottom navigation for phones (shown under 760 px wide and in the installed app). */
function app_bottom_nav($tabs, $active, $script, $isAdmin)
{
    $main = $isAdmin ? ['overzicht', 'bestellingen', 'haccp', 'menu'] : ['vandaag', 'keuken', 'haccp', 'kaart'];
    $main = array_values(array_filter($main, fn($k) => isset($tabs[$k])));
    $rest = array_diff_key($tabs, array_flip($main));
    $h = '<nav class="app-nav" aria-label="Snelmenu">';
    foreach ($main as $k) $h .= '<a data-tab="' . e($k) . '" href="' . e(self_url($script, $k)) . '"' . ($k === $active ? ' class="on" aria-current="page"' : '') . '>' . app_icon($k) . '<span>' . e($tabs[$k]) . '</span></a>';
    $h .= '<button type="button" data-more aria-expanded="false" aria-controls="app-sheet"' . (isset($rest[$active]) ? ' class="on"' : '') . '>' . app_icon('meer') . '<span>Meer</span><b class="tab-badge" data-more-badge hidden></b></button></nav>';
    $h .= '<div class="app-sheet" id="app-sheet" hidden><div class="app-sheet-in">';
    foreach ($rest as $k => $label) $h .= '<a data-tab="' . e($k) . '" href="' . e(self_url($script, $k)) . '"' . ($k === $active ? ' class="on"' : '') . '>' . e($label) . '</a>';
    return $h . '</div></div>';
}

/** Simple line icons (24 px, currentColor). */
function app_icon($k)
{
    $p = [
        'vandaag' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
        'overzicht' => '<rect x="4" y="4" width="7" height="7"/><rect x="13" y="4" width="7" height="7"/><rect x="4" y="13" width="7" height="7"/><rect x="13" y="13" width="7" height="7"/>',
        'keuken' => '<path d="M6 4v16M6 4c3 0 4 3 4 6H6M16 4v16M14 4v5a2 2 0 0 0 4 0V4"/>',
        'bestellingen' => '<path d="M7 3h10v18l-2.5-1.5L12 21l-2.5-1.5L7 21z"/><path d="M10 8h4M10 12h4"/>',
        'haccp' => '<path d="M12 3v11"/><circle cx="12" cy="17" r="3"/><path d="M10 3h4v11h-4z"/>',
        'kaart' => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 10h8M8 14h8M8 18h5"/>',
        'menu' => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 10h8M8 14h8M8 18h5"/>',
        'meer' => '<circle cx="6" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="18" cy="12" r="1.5"/>',
    ][$k] ?? '<circle cx="12" cy="12" r="8"/>';
    return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** JSON for the live badges: open tasks per tab, new online orders, total for the app icon. */
function app_status_json($isAdmin)
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $badges = [];
    foreach (today_todo($isAdmin) as $i) if (!$i['ok']) $badges[$i['tab']] = ($badges[$i['tab']] ?? 0) + 1;
    $orders = function_exists('kitchen_new_count') ? kitchen_new_count() : 0;
    $badges[$isAdmin ? 'bestellingen' : 'keuken'] = $orders;   // show the real order count, not "1 task"
    if ($isAdmin && function_exists('events_all')) { $ev = count(array_filter(events_all(), fn($e) => $e['status'] === 'new')); if ($ev) $badges['events'] = $ev; }
    $req = count(array_filter(requests_all(), fn($r) => $r['status'] === 'open'));
    if ($isAdmin && $req) $badges['aanvragen'] = $req;
    echo json_encode(['orders' => $orders, 'open' => array_sum($badges), 'badges' => $badges]);
    exit;
}

/** Card that invites staff to install the app. Hidden until the browser can install (or on iPhone). */
function app_install_card()
{
    return '<section class="card app-install" id="app-install" hidden><div><h2 class="h2">NANI als app</h2>'
         . '<p class="quiet small">Zet het personeelsplatform op je beginscherm. Dan open je inklokken, HACCP en de kaart met één tik.</p>'
         . '<p class="small" data-ios hidden>iPhone: tik onderaan op <strong>Deel</strong> en kies <strong>Zet op beginscherm</strong>.</p></div>'
         . '<div class="row-actions"><button type="button" class="btn btn-brass btn-sm" data-install hidden>Installeer</button>'
         . '<button type="button" class="btn btn-line btn-sm" data-hide>Niet nu</button></div></section>';
}

/**
 * Open tasks for today. Returns [['ok' => bool, 'text' => string, 'tab' => string], ...].
 * $isAdmin adds owner-only items (allergens, forgotten clock-outs, open shifts).
 */
function today_todo($isAdmin)
{
    $out = []; $today = date('Y-m-d'); $hour = (int)date('G');
    $tab = fn($staff, $admin) => $isAdmin ? $admin : $staff;

    // Online orders waiting in the kitchen
    if (function_exists('kitchen_new_count')) {
        $n = kitchen_new_count();
        if ($n) $out[] = ['ok' => false, 'text' => $n . ' nieuwe online bestelling' . ($n > 1 ? 'en' : '') . ' wacht' . ($n > 1 ? 'en' : '') . ' op de keuken', 'tab' => $tab('keuken', 'bestellingen')];
    }

    // HACCP: checklists and temperatures
    if (function_exists('haccp_day')) {
        $cfg = haccp_cfg(); $rows = haccp_day($today); $team = $isAdmin ? 'all' : user_team();
        $cfg['lists'] = array_filter($cfg['lists'], fn($l) => team_sees($l['team'] ?? 'boh', $team));
        $cfg['points'] = array_filter($cfg['points'], fn($pt) => team_sees($pt['team'] ?? 'boh', $team));
        foreach ($cfg['lists'] as $key => $list) {
            if (in_array($key, ['sluiten', 'zaal_sluiten', 'kassa'], true) && $hour < 21) continue;   // closing lists only matter at the end of service
            $done = array_filter($rows, fn($r) => $r['kind'] === 'checklist' && $r['list'] === $key);
            $out[] = $done ? ['ok' => true, 'text' => 'Checklist ' . strtolower($list['name']) . ' ingevuld', 'tab' => 'haccp']
                           : ['ok' => false, 'text' => 'Checklist ' . strtolower($list['name']) . ' nog niet ingevuld', 'tab' => 'haccp'];
        }
        $temps = array_filter($rows, fn($r) => $r['kind'] === 'temp');
        $measured = array_unique(array_column($temps, 'point'));
        $total = count($cfg['points']); $m = count(array_intersect(array_column($cfg['points'], 'name'), $measured));
        if ($total) $out[] = ['ok' => $m >= $total, 'text' => 'Temperaturen gemeten: ' . $m . ' van ' . $total, 'tab' => 'haccp'];
        $bad = array_filter($temps, fn($r) => !$r['ok']);
        if ($bad) $out[] = ['ok' => false, 'text' => count($bad) . ' temperatuur buiten de norm vandaag (' . implode(', ', array_unique(array_column($bad, 'point'))) . ')', 'tab' => 'haccp'];
    }

    // Weekly stock count: Sunday after service, per team
    if (function_exists('stock_counts_log') && date('N') == 7 && $hour >= 21) {
        foreach ($isAdmin ? array_keys(TEAMS) : [user_team()] as $tm) {
            $doneToday = array_filter(stock_counts_log(), fn($c) => substr($c['at'], 0, 10) === $today && ($c['team'] ?? '') === $tm);
            $out[] = ['ok' => (bool)$doneToday, 'text' => 'Zondagtelling ' . strtolower(TEAMS[$tm]) . ($doneToday ? ' gedaan' : ' nog te doen'), 'tab' => 'voorraad'];
        }
    }
    // Course lessons still open (staff only)
    if (!$isAdmin && function_exists('course_lessons')) {
        $me = current_user()['id'] ?? ''; $mine = course_progress()[$me] ?? [];
        $todo = array_filter(course_lessons(), fn($l) => team_sees($l['team'] ?? 'all') && !course_done($mine[$l['id']] ?? []));
        if ($todo) $out[] = ['ok' => false, 'text' => count($todo) . ' les' . (count($todo) > 1 ? 'sen' : '') . ' in de cursus nog te doen', 'tab' => 'cursus'];
    }

    // Stock running low
    if (function_exists('stock_data')) {
        $low = array_filter(stock_data()['items'], fn($i) => $i['status'] !== 'ok');
        if ($low) {
            $outN = count(array_filter($low, fn($i) => $i['status'] === 'out'));
            $out[] = ['ok' => false, 'text' => count($low) . ' product' . (count($low) > 1 ? 'en' : '') . ' bijna op' . ($outN ? ', waarvan ' . $outN . ' op' : '') . ($isAdmin ? ': bestellen' : ''), 'tab' => 'voorraad'];
        }
    }

    // Sold-out dishes (staff need to know what not to sell)
    if (function_exists('menu_items')) {
        $sold = array_filter(menu_items(), fn($i) => !empty($i['sold_out']));
        if ($sold) $out[] = ['ok' => false, 'text' => 'Uitverkocht: ' . implode(', ', array_slice(array_column($sold, 'name'), 0, 6)) . (count($sold) > 6 ? ' en ' . (count($sold) - 6) . ' meer' : ''), 'tab' => $tab('kaart', 'menu')];
        if ($isAdmin) {
            $noAl = count(array_filter(menu_items(), fn($i) => empty($i['allergens_checked'])));
            if ($noAl) $out[] = ['ok' => false, 'text' => $noAl . ' gerechten zonder nagekeken allergenen (wettelijk verplicht voor online bestellen)', 'tab' => 'menu'];
        }
    }

    if ($isAdmin) {
        // Forgotten clock-outs
        $stale = [];
        foreach (clock_periods() as $uid => $list) { $last = end($list); if ($last && $last['open'] && stale($last)) $stale[] = user_name($uid); }
        if ($stale) $out[] = ['ok' => false, 'text' => 'Vergeten uit te klokken: ' . implode(', ', $stale), 'tab' => 'klok'];
        // Open shifts in the next 7 days
        $limit = strtotime('+7 days');
        $open = array_filter(shifts(), fn($s) => empty($s['user']) && shift_starts($s) > time() && shift_starts($s) < $limit);
        if ($open) $out[] = ['ok' => false, 'text' => count($open) . ' open shift' . (count($open) > 1 ? 's' : '') . ' de komende 7 dagen', 'tab' => 'rooster'];
    }

    usort($out, fn($a, $b) => $a['ok'] <=> $b['ok']);   // open items first
    return $out;
}

function today_todo_card($isAdmin)
{
    $items = today_todo($isAdmin); $script = $isAdmin ? 'admin.php' : 'index.php';
    $open = count(array_filter($items, fn($i) => !$i['ok']));
    $h = '<section class="card todo"><h2 class="h2">Te doen vandaag' . ($open ? ' <span class="todo-n">' . $open . '</span>' : '') . '</h2>';
    if (!$items) return $h . '<p class="quiet">Niets open. Rustige dag.</p></section>';
    $h .= '<ul class="todo-list">';
    foreach ($items as $i) $h .= '<li class="' . ($i['ok'] ? 'is-ok' : 'is-open') . '"><a href="' . e(self_url($script, $i['tab'])) . '"><span class="todo-dot" aria-hidden="true"></span><span>' . e($i['text']) . '</span><span class="todo-go" aria-hidden="true">›</span></a></li>';
    return $h . '</ul></section>';
}

/** Big tap targets on the staff home screen. */
function app_tiles()
{
    $tiles = ['keuken' => ['Keuken', 'Bestellingen en tickets'], 'haccp' => ['Checklists', 'Openen, sluiten, kassa'], 'kaart' => ['Kaart', 'Allergenen en uitverkocht'],
              'voorraad' => ['Voorraad', 'Iets bijna op?'], 'rooster' => ['Rooster', 'Mijn en open shifts'], 'uren' => ['Uren', 'Wat ik gewerkt heb'], 'cursus' => ['Cursus', 'Lessen en quiz']];
    $h = '<nav class="tiles" aria-label="Snel naar">';
    foreach ($tiles as $k => [$t, $s]) $h .= '<a class="tile" href="' . e(self_url('index.php', $k)) . '"><strong>' . e($t) . '</strong><span>' . e($s) . '</span></a>';
    return $h . '</nav>';
}
