<?php
/**
 * staff/index.php — NANI personeelsplatform (staff side).
 * Inklokken/uitklokken, rooster, uren, aanvragen, account. Only works on the restaurant wifi.
 */
require __DIR__ . '/includes/core.php';
foreach (['menu', 'kitchen', 'haccp', 'stock', 'course', 'app'] as $__m) require __DIR__ . '/includes/mod-' . $__m . '.php';
staff_session();
try { require_once __DIR__ . '/includes/report.php'; report_maybe_send(); stock_mail_maybe_send(); } catch (Throwable $__e) { error_log('weekrapport: ' . $__e->getMessage()); }
try { require_once dirname(__DIR__) . '/includes/events-store.php'; require_once dirname(__DIR__) . '/includes/retention.php'; retention_maybe_run(); } catch (Throwable $__e) { error_log('retention: ' . $__e->getMessage()); }
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$me = current_user();
if ($me && $me['role'] === 'admin') go(self_url('admin.php'));
if (!on_restaurant_network()) blocked_page('staff');

$p = $_GET['p'] ?? 'vandaag';
$TABS = ['vandaag' => 'Vandaag', 'keuken' => 'Keuken', 'haccp' => 'Checklists', 'kaart' => 'Kaart', 'voorraad' => 'Voorraad', 'cursus' => 'Cursus', 'rooster' => 'Rooster', 'uren' => 'Uren', 'aanvragen' => 'Aanvragen', 'account' => 'Account'];

/* ---------------------------------------------------------------- not logged in */
if (!$me) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $p === 'login') {
        if (!csrf_ok()) $err = 'Je sessie was verlopen. Probeer opnieuw.';
        else $err = attempt_login((string)($_POST['user'] ?? ''), (string)($_POST['password'] ?? ''), 'staff');
        if ($err === '') go(self_url('index.php'));
    }
    page_open('Aanmelden', 'staff');
    echo '<section class="card login">' . mon(72, BRAND['brass'], BRAND['black'], '')
       . '<h1 class="h">' . (date('G') < 12 ? 'Goedemorgen.' : (date('G') < 18 ? 'Goedemiddag.' : 'Goedenavond.')) . '</h1><p class="quiet">Meld je aan om in te klokken.</p>';
    if (!admin_ready()) echo '<p class="flash flash-warn">Het platform is nog niet ingesteld. De zaakvoerder moet eerst <a href="' . e(self_url('admin.php')) . '">de admin instellen</a>.</p>';
    if ($err) echo '<p class="flash flash-err" role="alert">' . e($err) . '</p>';
    echo '<form method="post" action="' . e(self_url('index.php', 'login')) . '" class="form">' . csrf_field()
       . '<fieldset class="who"><legend class="lbl">Wie ben je?</legend><div class="who-grid">';
    $first = true;
    foreach (staff_users() as $id => $u) {
        $chk = (($_POST['user'] ?? '') === $id) ? ' checked' : '';
        echo '<label class="who-btn"><input type="radio" name="user" value="' . e($id) . '" required' . $chk . '><span>' . e($u['name']) . '</span></label>';
    }
    echo '</div></fieldset>'
       . '<label class="lbl" for="pw">Wachtwoord</label><input class="in" id="pw" type="password" name="password" autocomplete="current-password" required>'
       . '<button class="btn btn-brass btn-block">Aanmelden</button></form></section>';
    page_close(); exit;
}

/* ---------------------------------------------------------------- actions */
$uid = $me['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Je sessie was verlopen. Probeer opnieuw.', 'err'); go(self_url('index.php', $p)); }
    $act = $_POST['act'] ?? '';
    if ($p === 'logout') { $_SESSION = []; session_destroy(); go(self_url('index.php')); }

    $back = self_url('index.php', $p, array_intersect_key($_GET, ['q' => 1, 'al' => 1]));
    if ($act === 'menu_soldout') { menu_handle($act); go($back); }
    if (course_handle($act, false)) go(self_url('index.php', 'cursus', isset($_GET['l']) ? ['l' => (string)$_GET['l']] : []));
    if (kitchen_handle($act, false) || haccp_handle($act, false) || stock_handle($act, false)) go($back);
    if ($act === 'clock') {
        [$ok, $msg] = clock_action($uid, (string)($_POST['type'] ?? ''), (string)($_POST['area'] ?? ''), (string)($_POST['note'] ?? ''));
        flash($msg, $ok ? 'ok' : 'warn');
        go(self_url('index.php'));
    }
    if ($act === 'claim' || $act === 'release') {
        $sid = (string)($_POST['shift'] ?? ''); $msg = ['Die shift bestaat niet meer.', 'err'];
        sd_update('shifts.json', function ($list) use ($sid, $uid, $act, &$msg) {
            foreach ($list as &$s) if ($s['id'] === $sid) {
                if ($act === 'claim') {
                    if (!empty($s['user'])) $msg = ['Iemand anders was je net voor.', 'warn'];
                    elseif (shift_starts($s) < time()) $msg = ['Die shift is al begonnen.', 'warn'];
                    else { $s['user'] = $uid; $s['claimed'] = date('c'); $msg = ['Shift genomen: ' . nl_date($s['date']) . ', ' . $s['start'] . '–' . $s['end'] . '.', 'ok']; }
                } else {
                    if (($s['user'] ?? '') !== $uid) $msg = ['Dat is niet jouw shift.', 'err'];
                    elseif (shift_starts($s) - time() < STAFF['release_hours'] * 3600) $msg = ['Minder dan ' . STAFF['release_hours'] . ' uur op voorhand: vraag het aan de zaakvoerder.', 'warn'];
                    else { $s['user'] = null; $s['released_by'] = $uid; $msg = ['Shift teruggegeven.', 'ok']; }
                }
            }
            unset($s);
            return $list;
        });
        flash($msg[0], $msg[1]); go(self_url('index.php', 'rooster'));
    }
    if ($act === 'request') {
        $type = (string)($_POST['type'] ?? ''); $from = (string)($_POST['from'] ?? ''); $to = (string)($_POST['to'] ?? $from);
        $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 600);
        if (!isset(REQ_TYPES[$type]) || !valid_date($from) || ($to !== '' && !valid_date($to))) flash('Kies een soort aanvraag en een geldige datum.', 'err');
        else {
            if ($to === '' || $to < $from) $to = $from;
            sd_update('requests.json', function ($r) use ($uid, $type, $from, $to, $note) {
                $r[] = ['id' => sd_id('r'), 'user' => $uid, 'type' => $type, 'from' => $from, 'to' => $to, 'note' => $note, 'status' => 'open', 'created' => date('c')];
                return $r;
            });
            flash('Aanvraag verstuurd. Je ziet hier wanneer ze beantwoord is.');
        }
        go(self_url('index.php', 'aanvragen'));
    }
    if ($act === 'password') {
        $u = users()[$uid];
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $u['hash'])) flash('Je huidige wachtwoord klopt niet.', 'err');
        elseif (strlen($new) < 8) flash('Kies een wachtwoord van minstens 8 tekens.', 'err');
        elseif ($new !== ($_POST['again'] ?? '')) flash('De twee nieuwe wachtwoorden zijn niet gelijk.', 'err');
        else { set_password($uid, $new); flash('Wachtwoord gewijzigd.'); }
        go(self_url('index.php', 'account'));
    }
    go(self_url('index.php', $p));
}

/* ---------------------------------------------------------------- pages */
if ($p === 'status') app_status_json(false);
if ($p === 'keuken' && !empty($_GET['json'])) kitchen_staff_page();
if ($p === 'bon') kitchen_ticket_page();
if (!isset($TABS[$p])) $p = 'vandaag';
page_open($TABS[$p], 'staff', $TABS, $p);
$today = date('Y-m-d');
$myShifts = array_values(array_filter(shifts(), fn($s) => ($s['user'] ?? '') === $uid && $s['date'] >= $today));

if ($p === 'keuken') kitchen_staff_page();
if ($p === 'haccp') haccp_staff_page();
if ($p === 'kaart') menu_staff_page();
if ($p === 'voorraad') stock_staff_page();
if ($p === 'cursus') course_staff_page();

if ($p === 'vandaag') {
    $open = clock_status($uid);
    $todayShift = null; foreach ($myShifts as $s) if ($s['date'] === $today) { $todayShift = $s; break; }
    echo '<p class="lbl brass">' . e(nl_date($today)) . '</p><h1 class="h">Hallo ' . e($me['name']) . '.</h1>';
    echo app_install_card();
    echo '<section class="card clock ' . ($open ? 'is-in' : 'is-out') . '">';
    if ($open) {
        $onBreak = $open['on_break'];
        echo '<p class="lbl">' . ($onBreak ? 'In pauze sinds ' . e(hhmm(end($open['breaks'])[0])) : 'Ingeklokt sinds ' . e(hhmm($open['in']['at'])) . ' · ' . e(area_name($open['in']['area'] ?? ''))) . '</p>'
           . '<p class="clock-big"' . ($onBreak ? '' : ' data-tick="' . (time() - open_worked($open)) . '"') . '>' . e(hm(open_worked($open))) . '</p>'
           . '<p class="small quiet">Gewerkt, pauzes niet meegeteld' . ($open['break_secs'] || $open['breaks'] ? ' · ' . count($open['breaks']) . ' pauze(s)' : '') . '</p>';
        echo '<form method="post" action="' . e(self_url('index.php')) . '">' . csrf_field() . '<input type="hidden" name="act" value="clock"><input type="hidden" name="type" value="' . ($onBreak ? 'resume' : 'pause') . '"><button class="btn btn-line btn-block">' . ($onBreak ? 'Pauze stoppen' : 'Pauze starten') . '</button></form>';
        if (stale($open)) echo '<p class="flash flash-warn">Deze shift staat al heel lang open. Vergeten uit te klokken? Klok uit en laat het de zaakvoerder weten.</p>';
        echo '<form method="post" class="form" action="' . e(self_url('index.php')) . '">' . csrf_field()
           . '<input type="hidden" name="act" value="clock"><input type="hidden" name="type" value="out">'
           . '<label class="lbl" for="note">Opmerking (optioneel)</label><input class="in" id="note" name="note" maxlength="200" placeholder="bv. later gestopt door groep van 12">'
           . '<button class="btn btn-big btn-line">Uitklokken</button></form>';
    } else {
        echo '<p class="lbl">Niet ingeklokt</p>';
        if ($todayShift) echo '<p class="clock-shift">Jouw shift vandaag: <strong>' . e($todayShift['start'] . '–' . $todayShift['end']) . '</strong> · ' . e(area_name($todayShift['area'])) . '</p>';
        echo '<form method="post" class="form" action="' . e(self_url('index.php')) . '">' . csrf_field()
           . '<input type="hidden" name="act" value="clock"><input type="hidden" name="type" value="in">'
           . '<fieldset><legend class="lbl">Waar werk je?</legend><div class="chips">';
        $def = $todayShift['area'] ?? array_key_first(STAFF['areas']);
        foreach (STAFF['areas'] as $k => $n) echo '<label class="chip"><input type="radio" name="area" value="' . e($k) . '"' . ($k === $def ? ' checked' : '') . '><span>' . e($n) . '</span></label>';
        echo '</div></fieldset>'
           . '<label class="lbl" for="note">Opmerking (optioneel)</label><input class="in" id="note" name="note" maxlength="200">'
           . '<button class="btn btn-big btn-brass">Inklokken</button></form>';
    }
    echo '<p class="small quiet">Elke klok wordt bewaard met tijd en netwerk. Een fout? Laat het de zaakvoerder weten: alleen die kan een registratie verwijderen of aanpassen.</p></section>';

    // what needs doing today + quick links
    echo today_todo_card(false) . app_tiles();

    // today's log
    $mine = array_filter(clock_entries(), fn($en) => $en['user'] === $uid && substr($en['at'], 0, 10) === $today);
    if ($mine) {
        echo '<section class="card"><h2 class="h2">Vandaag geregistreerd</h2><ul class="log">';
        foreach ($mine as $en) echo '<li class="' . ($en['void'] ? 'void' : '') . '"><span class="t">' . e(hhmm($en['at'])) . '</span><span>' . e(clock_label($en['type'])) . ' · ' . e(area_name($en['area'] ?? '')) . ($en['source'] === 'admin' ? ' · aangepast door admin' : '') . '</span>' . ($en['void'] ? '<span class="tag">verwijderd</span>' : '') . '</li>';
        echo '</ul></section>';
    }
    // next shift + notes
    echo '<div class="grid2">';
    echo '<section class="card"><h2 class="h2">Volgende shift</h2>';
    $next = null; foreach ($myShifts as $s) if (shift_starts($s) > time() - 3600) { $next = $s; break; }
    echo $next ? '<p class="big">' . e(nl_date($next['date'])) . '</p><p>' . e($next['start'] . '–' . $next['end']) . ' · ' . e(area_name($next['area'])) . '</p>' : '<p class="quiet">Nog niets ingepland. Kijk bij <a href="' . e(self_url('index.php', 'rooster')) . '">Rooster</a> voor open shifts.</p>';
    echo '</section><section class="card"><h2 class="h2">Prikbord</h2>';
    $notes = array_slice(notes_all(), 0, 3);
    if (!$notes) echo '<p class="quiet">Geen berichten.</p>';
    foreach ($notes as $n) echo '<article class="note"><p>' . nl2br(e($n['text'])) . '</p><p class="small quiet">' . e(nl_short(substr($n['created'], 0, 10))) . '</p></article>';
    echo '</section></div>';
}

if ($p === 'rooster') {
    echo '<h1 class="h">Rooster</h1>';
    echo '<section class="card"><h2 class="h2">Mijn shifts</h2>';
    if (!$myShifts) echo '<p class="quiet">Je hebt nog geen shifts ingepland.</p>';
    else {
        echo '<ul class="shifts">';
        foreach ($myShifts as $s) {
            $canRelease = shift_starts($s) - time() >= STAFF['release_hours'] * 3600;
            echo '<li><div><strong>' . e(nl_date($s['date'])) . '</strong><span>' . e($s['start'] . '–' . $s['end']) . ' · ' . e(area_name($s['area'])) . ($s['note'] ? ' · ' . e($s['note']) : '') . '</span></div>';
            if ($canRelease) echo '<form method="post" action="' . e(self_url('index.php', 'rooster')) . '" data-confirm="Deze shift teruggeven?">' . csrf_field() . '<input type="hidden" name="act" value="release"><input type="hidden" name="shift" value="' . e($s['id']) . '"><button class="btn btn-sm btn-line">Teruggeven</button></form>';
            echo '</li>';
        }
        echo '</ul><p class="small quiet">Teruggeven kan tot ' . STAFF['release_hours'] . ' uur voor de start. Daarna via de zaakvoerder.</p>';
    }
    echo '</section>';
    $openShifts = array_filter(shifts(), fn($s) => empty($s['user']) && shift_starts($s) > time());
    echo '<section class="card"><h2 class="h2">Open shifts</h2><p class="quiet small">Kies een shift die nog vrij is. Wie eerst kiest, krijgt hem.</p>';
    if (!$openShifts) echo '<p class="quiet">Er zijn nu geen open shifts.</p>';
    else {
        echo '<ul class="shifts">';
        foreach ($openShifts as $s) echo '<li><div><strong>' . e(nl_date($s['date'])) . '</strong><span>' . e($s['start'] . '–' . $s['end']) . ' · ' . e(area_name($s['area'])) . ($s['note'] ? ' · ' . e($s['note']) : '') . '</span></div>'
            . '<form method="post" action="' . e(self_url('index.php', 'rooster')) . '">' . csrf_field() . '<input type="hidden" name="act" value="claim"><input type="hidden" name="shift" value="' . e($s['id']) . '"><button class="btn btn-sm btn-brass">Neem deze shift</button></form></li>';
        echo '</ul>';
    }
    echo '</section>';
    // team view this week
    $ws = week_start(); $we = date('Y-m-d', strtotime($ws . ' +7 days'));
    $week = array_filter(shifts(), fn($s) => $s['date'] >= $ws && $s['date'] < $we && !empty($s['user']));
    echo '<section class="card"><h2 class="h2">Team deze week</h2>';
    if (!$week) echo '<p class="quiet">Nog niets ingepland deze week.</p>';
    else { echo '<ul class="shifts compact">'; foreach ($week as $s) echo '<li><div><strong>' . e(nl_short($s['date'])) . ' · ' . e(user_name($s['user'])) . '</strong><span>' . e($s['start'] . '–' . $s['end']) . ' · ' . e(area_name($s['area'])) . '</span></div></li>'; echo '</ul>'; }
    echo '</section>';
}

if ($p === 'uren') {
    $ws = week_start($_GET['week'] ?? null); if (!valid_date($ws)) $ws = week_start();
    $we = date('Y-m-d', strtotime($ws . ' +7 days'));
    $h = hours_between($ws, $we)[$uid] ?? ['total' => 0, 'days' => []];
    $prev = date('Y-m-d', strtotime($ws . ' -7 days')); $nextW = $we;
    echo '<h1 class="h">Mijn uren</h1><div class="weeknav"><a class="btn btn-sm btn-line" href="' . e(self_url('index.php', 'uren', ['week' => $prev])) . '">← Vorige</a>'
       . '<span>Week van ' . e(nl_date($ws, false)) . '</span>'
       . ($nextW <= date('Y-m-d') ? '<a class="btn btn-sm btn-line" href="' . e(self_url('index.php', 'uren', ['week' => $nextW])) . '">Volgende →</a>' : '<span></span>') . '</div>';
    echo '<section class="card"><p class="lbl">Totaal deze week</p><p class="clock-big">' . e(hm($h['total'] ?? 0)) . '</p><table class="tbl"><tbody>';
    for ($i = 0; $i < 7; $i++) { $d = date('Y-m-d', strtotime($ws . " +$i days")); echo '<tr><td>' . e(nl_short($d)) . '</td><td class="num">' . (isset($h['days'][$d]) ? e(hm($h['days'][$d])) : '<span class="quiet">–</span>') . '</td></tr>'; }
    echo '</tbody></table></section>';
    $entries = array_filter(clock_entries(), fn($en) => $en['user'] === $uid && substr($en['at'], 0, 10) >= $ws && substr($en['at'], 0, 10) < $we);
    echo '<section class="card"><h2 class="h2">Alle registraties</h2>';
    if (!$entries) echo '<p class="quiet">Geen registraties deze week.</p>';
    else { echo '<ul class="log">'; foreach ($entries as $en) echo '<li class="' . ($en['void'] ? 'void' : '') . '"><span class="t">' . e(nl_short($en['at']) . ' ' . hhmm($en['at'])) . '</span><span>' . e(clock_label($en['type'])) . ' · ' . e(area_name($en['area'] ?? '')) . ($en['source'] === 'admin' ? ' · door admin' : '') . '</span>' . ($en['void'] ? '<span class="tag">verwijderd: ' . e($en['void']['reason']) . '</span>' : '') . '</li>'; echo '</ul>'; }
    echo '<p class="small quiet">Uren tellen op de dag waarop je inklokt. Klopt er iets niet, laat het de zaakvoerder weten.</p></section>';
}

if ($p === 'aanvragen') {
    echo '<h1 class="h">Aanvragen</h1><section class="card"><h2 class="h2">Nieuwe aanvraag</h2>'
       . '<form method="post" class="form" action="' . e(self_url('index.php', 'aanvragen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="request">'
       . '<label class="lbl" for="rt">Soort</label><select class="in" id="rt" name="type">';
    foreach (REQ_TYPES as $k => $n) echo '<option value="' . e($k) . '">' . e($n) . '</option>';
    echo '</select><div class="row2"><div><label class="lbl" for="rf">Van</label><input class="in" type="date" id="rf" name="from" required min="' . e($today) . '"></div>'
       . '<div><label class="lbl" for="rto">Tot en met</label><input class="in" type="date" id="rto" name="to" min="' . e($today) . '"></div></div>'
       . '<label class="lbl" for="rn">Uitleg</label><textarea class="in" id="rn" name="note" rows="3" maxlength="600" placeholder="bv. examen, ruil met Nicole, enkel beschikbaar na 18:00"></textarea>'
       . '<button class="btn btn-brass">Verstuur aanvraag</button></form></section>';
    $mine = array_filter(requests_all(), fn($r) => $r['user'] === $uid);
    echo '<section class="card"><h2 class="h2">Mijn aanvragen</h2>';
    if (!$mine) echo '<p class="quiet">Nog geen aanvragen.</p>';
    else { echo '<ul class="shifts">'; foreach ($mine as $r) echo '<li><div><strong>' . e(REQ_TYPES[$r['type']]) . ' · ' . e(nl_short($r['from'])) . ($r['to'] !== $r['from'] ? ' – ' . e(nl_short($r['to'])) : '') . '</strong><span>' . e($r['note']) . (!empty($r['admin_note']) ? ' · Antwoord: ' . e($r['admin_note']) : '') . '</span></div><span class="status st-' . e($r['status']) . '">' . e(REQ_STATUS[$r['status']]) . '</span></li>'; echo '</ul>'; }
    echo '</section>';
}

if ($p === 'account') {
    echo '<h1 class="h">Account</h1><section class="card"><h2 class="h2">Wachtwoord wijzigen</h2>'
       . '<form method="post" class="form" action="' . e(self_url('index.php', 'account')) . '">' . csrf_field() . '<input type="hidden" name="act" value="password">'
       . '<label class="lbl" for="c">Huidig wachtwoord</label><input class="in" type="password" id="c" name="current" autocomplete="current-password" required>'
       . '<label class="lbl" for="n">Nieuw wachtwoord (min. 8 tekens)</label><input class="in" type="password" id="n" name="new" minlength="8" autocomplete="new-password" required>'
       . '<label class="lbl" for="a">Nieuw wachtwoord, nog eens</label><input class="in" type="password" id="a" name="again" minlength="8" autocomplete="new-password" required>'
       . '<button class="btn btn-brass">Opslaan</button></form></section>'
       . '<section class="card"><form method="post" action="' . e(self_url('index.php', 'logout')) . '">' . csrf_field() . '<button class="btn btn-line">Afmelden</button></form></section>';
}

page_close();
