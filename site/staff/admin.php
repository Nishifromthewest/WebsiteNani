<?php
/**
 * staff/admin.php — NANI personeelsplatform, admin side (zaakvoerder).
 * Live overview, prikklok log (remove/correct with audit trail), uren + CSV, rooster, personeel,
 * aanvragen, prikbord, wifi-slot.
 */
require __DIR__ . '/includes/core.php';
foreach (['menu', 'kitchen', 'haccp', 'stock', 'course', 'dash', 'events', 'app'] as $__m) require __DIR__ . '/includes/mod-' . $__m . '.php';
staff_session();
try { require_once __DIR__ . '/includes/report.php'; report_maybe_send(); stock_mail_maybe_send(); } catch (Throwable $__e) { error_log('weekrapport: ' . $__e->getMessage()); }
try { require_once dirname(__DIR__) . '/includes/events-store.php'; require_once dirname(__DIR__) . '/includes/retention.php'; retention_maybe_run(); } catch (Throwable $__e) { error_log('retention: ' . $__e->getMessage()); }
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$p = $_GET['p'] ?? 'overzicht';
$TABS = ['overzicht' => 'Overzicht', 'dashboard' => 'Dashboard', 'menu' => 'Menu', 'bestellingen' => 'Bestellingen', 'events' => 'Events', 'klok' => 'Prikklok', 'uren' => 'Uren', 'rooster' => 'Rooster', 'haccp' => 'HACCP', 'voorraad' => 'Voorraad', 'personeel' => 'Personeel', 'cursus' => 'Cursus', 'aanvragen' => 'Aanvragen', 'prikbord' => 'Prikbord', 'rapport' => 'Weekrapport', 'instellingen' => 'Wifi & instellingen'];
$me = current_user();
if ($me && $me['role'] !== 'admin') go(self_url('index.php'));
if (!network_ok('admin')) blocked_page('admin');

/* ---------------------------------------------------------------- first run: create admin password */
if (!admin_ready()) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
        $key = 'setup|' . client_ip();
        $pw = (string)($_POST['password'] ?? '');
        $setupCode = strtoupper(trim((string)STAFF['setup_code']));
        if (login_blocked($key)) $err = 'Te veel foute pogingen. Probeer over 15 minuten opnieuw.';
        elseif (strlen($setupCode) < 8 || strpos($setupCode, 'CHANGE-ME') !== false) $err = 'Kies eerst een eigen installatiecode (min. 8 tekens) in staff/includes/config.php. De voorbeeldcode werkt niet.';
        elseif (!hash_equals($setupCode, strtoupper(trim((string)($_POST['code'] ?? ''))))) { login_failed($key); $err = 'De installatiecode klopt niet. Je vindt ze in staff/includes/config.php, of als dat bestand er niet is in nani-data/staff/secrets.json.'; }
        elseif (strlen($pw) < 10) $err = 'Kies een wachtwoord van minstens 10 tekens.';
        elseif ($pw !== ($_POST['again'] ?? '')) $err = 'De twee wachtwoorden zijn niet gelijk.';
        else { set_password('admin', $pw); session_regenerate_id(true); $_SESSION['uid'] = 'admin'; $_SESSION['since'] = time(); flash('Admin ingesteld. Geef nu iedereen een wachtwoord bij Personeel, en zet het wifi-slot aan bij Wifi & instellingen.'); go(self_url('admin.php', 'personeel')); }
    }
    page_open('Admin instellen', 'admin');
    echo '<section class="card login">' . mon(72, BRAND['brass'], BRAND['black'], '') . '<h1 class="h">Admin instellen</h1><p class="quiet">Eenmalig: kies het wachtwoord voor de zaakvoerder. Gebruikersnaam is <strong>admin</strong>.</p>';
    if ($err) echo '<p class="flash flash-err" role="alert">' . e($err) . '</p>';
    echo '<form method="post" class="form" action="' . e(self_url('admin.php')) . '">' . csrf_field()
       . '<label class="lbl" for="code">Installatiecode</label><input class="in" id="code" name="code" autocomplete="off" required>'
       . '<label class="lbl" for="pw">Nieuw admin-wachtwoord (min. 10 tekens)</label><input class="in" id="pw" type="password" name="password" minlength="10" autocomplete="new-password" required>'
       . '<label class="lbl" for="pw2">Nog eens</label><input class="in" id="pw2" type="password" name="again" minlength="10" autocomplete="new-password" required>'
       . '<button class="btn btn-brass btn-block">Opslaan en aanmelden</button></form></section>';
    page_close(); exit;
}

/* ---------------------------------------------------------------- login */
if (!$me) {
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $p === 'login') {
        if (!csrf_ok()) $err = 'Je sessie was verlopen. Probeer opnieuw.';
        else $err = attempt_login('admin', (string)($_POST['password'] ?? ''), 'admin');
        if ($err === '') go(self_url('admin.php'));
    }
    page_open('Admin', 'admin');
    echo '<section class="card login">' . mon(72, BRAND['brass'], BRAND['black'], '') . '<h1 class="h">Admin</h1>';
    if ($err) echo '<p class="flash flash-err" role="alert">' . e($err) . '</p>';
    echo '<form method="post" class="form" action="' . e(self_url('admin.php', 'login')) . '">' . csrf_field()
       . '<label class="lbl" for="pw">Admin-wachtwoord</label><input class="in" id="pw" type="password" name="password" autocomplete="current-password" required>'
       . '<button class="btn btn-brass btn-block">Aanmelden</button></form><p class="small quiet"><a href="' . e(self_url('index.php')) . '">Naar het personeelsplatform</a></p></section>';
    page_close(); exit;
}

if ($p === 'haccp' && ($_GET['export'] ?? '') === '1') { haccp_admin_page(); exit; }

/* ---------------------------------------------------------------- CSV export */
if ($p === 'export') {
    $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? '';
    if (!valid_date($from) || !valid_date($to)) { $from = date('Y-m-01'); $to = date('Y-m-t'); }
    $toEx = date('Y-m-d', strtotime($to . ' +1 day'));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="nani-uren-' . $from . '-tot-' . $to . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    csv_row($o, ['Medewerker', 'Datum', 'In', 'Uit', 'Zone', 'Pauze (u:mm)', 'Gewerkt (u:mm)', 'Uren (decimaal)', 'Opmerking']);
    $totals = [];
    foreach (clock_periods() as $uid => $list) foreach ($list as $per) {
        if (!$per['in']) continue;
        $day = substr($per['in']['at'], 0, 10); if ($day < $from || $day >= $toEx) continue;
        csv_row($o, [user_name($uid), $day, hhmm($per['in']['at']), $per['out'] ? hhmm($per['out']['at']) : 'NIET UITGEKLOKT', area_name($per['in']['area'] ?? ''),
            $per['out'] ? hm($per['break_secs']) : '', $per['out'] ? hm($per['secs']) : '', $per['out'] ? dec_hours($per['secs']) : '', trim(($per['in']['note'] ?? '') . ' ' . ($per['out']['note'] ?? ''))]);
        $totals[$uid] = ($totals[$uid] ?? 0) + $per['secs'];
    }
    csv_row($o, []);
    foreach ($totals as $uid => $s) csv_row($o, ['TOTAAL ' . user_name($uid), $from . ' – ' . $to, '', '', '', '', hm($s), dec_hours($s), '']);
    fclose($o); exit;
}

/* ---------------------------------------------------------------- actions */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('Je sessie was verlopen. Probeer opnieuw.', 'err'); go(self_url('admin.php', $p)); }
    if ($p === 'logout') { $_SESSION = []; session_destroy(); go(self_url('admin.php')); }
    $act = $_POST['act'] ?? ''; $back = self_url('admin.php', $p, array_intersect_key($_GET, ['user' => 1, 'from' => 1, 'to' => 1, 'week' => 1, 'q' => 1]));
    // modules
    if (menu_handle($act)) go($act === 'menu_al_confirm' ? self_url('admin.php', 'menu', ['al' => '1']) : (isset($_GET['edit']) && $act === 'menu_add' ? self_url('admin.php', 'menu', ['edit' => $_GET['edit']]) . '#e-' . rawurlencode($_GET['edit']) : $back));
    if (kitchen_handle($act, true) || haccp_handle($act, true) || stock_handle($act, true) || course_handle($act, true) || dash_handle($act) || events_handle($act)) go($back . (isset($_GET['st']) ? (strpos($back, '?') ? '&' : '?') . 'st=' . rawurlencode($_GET['st']) : ''));

    // --- prikklok: remove (void) or add a correction. Nothing is erased; both are appended to the log.
    if ($act === 'void') {
        $id = (string)($_POST['entry'] ?? ''); $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);
        $target = null; foreach (clock_entries() as $en) if ($en['id'] === $id) $target = $en;
        if (!$target) flash('Registratie niet gevonden.', 'err');
        elseif ($target['void']) flash('Die registratie is al verwijderd.', 'warn');
        elseif ($reason === '') flash('Geef een reden op. Die blijft bewaard bij de registratie.', 'err');
        else { clock_append(['type' => 'void', 'target' => $id, 'user' => $target['user'], 'at' => date('c'), 'by' => 'admin', 'reason' => $reason, 'ip' => client_ip()]); flash('Registratie verwijderd. Ze blijft zichtbaar als doorgestreept, met jouw reden.'); }
        go($back);
    }
    if ($act === 'add') {
        $u = (string)($_POST['user'] ?? ''); $type = (string)($_POST['type'] ?? ''); $d = (string)($_POST['date'] ?? ''); $t = (string)($_POST['time'] ?? '');
        $area = (string)($_POST['area'] ?? ''); $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);
        if (!isset(staff_users(false)[$u]) || !isset(CLOCK_TYPES[$type]) || !valid_date($d) || !valid_time($t)) flash('Kies medewerker, in/uit, datum en uur.', 'err');
        elseif ($reason === '') flash('Geef een reden op voor de correctie.', 'err');
        elseif (strtotime("$d $t") > time() + 300) flash('Een correctie kan niet in de toekomst liggen.', 'err');
        else {
            $at = date('c', strtotime("$d $t"));
            clock_append(['type' => $type, 'user' => $u, 'at' => $at, 'area' => isset(STAFF['areas'][$area]) ? $area : '', 'source' => 'admin', 'by' => 'admin', 'ip' => client_ip(), 'note' => $reason]);
            flash('Correctie toegevoegd: ' . user_name($u) . ' ' . strtolower(clock_label($type)) . ' op ' . nl_short($d) . ' om ' . $t . '.');
        }
        go($back);
    }

    // --- rooster
    if ($act === 'shift_add') {
        $d = (string)($_POST['date'] ?? ''); $s = (string)($_POST['start'] ?? ''); $en = (string)($_POST['end'] ?? '');
        $area = (string)($_POST['area'] ?? ''); $u = (string)($_POST['user'] ?? ''); $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 120);
        $weeks = max(1, min(12, (int)($_POST['weeks'] ?? 1)));
        if (!valid_date($d) || !valid_time($s) || !valid_time($en) || !isset(STAFF['areas'][$area])) flash('Vul datum, begin, einde en zone in.', 'err');
        elseif ($u !== '' && !isset(staff_users()[$u])) flash('Onbekende medewerker.', 'err');
        else {
            sd_update('shifts.json', function ($list) use ($d, $s, $en, $area, $u, $note, $weeks) {
                for ($i = 0; $i < $weeks; $i++)
                    $list[] = ['id' => sd_id('s'), 'date' => date('Y-m-d', strtotime($d . " +$i weeks")), 'start' => $s, 'end' => $en, 'area' => $area, 'user' => $u ?: null, 'note' => $note, 'created' => date('c')];
                return $list;
            });
            flash($weeks > 1 ? "$weeks shifts toegevoegd (elke week)." : 'Shift toegevoegd' . ($u ? ' voor ' . user_name($u) : ' als open shift') . '.');
        }
        go($back);
    }
    if ($act === 'shift_assign' || $act === 'shift_del') {
        $sid = (string)($_POST['shift'] ?? ''); $u = (string)($_POST['user'] ?? '');
        sd_update('shifts.json', function ($list) use ($sid, $u, $act) {
            foreach ($list as $i => $s) if ($s['id'] === $sid) {
                if ($act === 'shift_del') unset($list[$i]);
                else $list[$i]['user'] = ($u !== '' && isset(staff_users()[$u])) ? $u : null;
            }
            return array_values($list);
        });
        flash($act === 'shift_del' ? 'Shift verwijderd.' : 'Shift aangepast.');
        go($back);
    }

    // --- personeel
    if ($act === 'staff_add') {
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 40);
        $id = strtolower(preg_replace('/[^a-z0-9]+/i', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name));
        if ($name === '' || $id === '' || $id === 'admin') flash('Geef een naam op.', 'err');
        else {
            $all = users(); $base = $id; $n = 2; while (isset($all[$id])) $id = $base . $n++;
            sd_update('users.json', function ($d) use ($id, $name) { $d[$id] = ['name' => $name, 'role' => 'staff', 'hash' => null, 'active' => true, 'created' => date('c')]; return $d; });
            flash($name . ' toegevoegd. Stel nu een wachtwoord in.');
        }
        go($back);
    }
    if ($act === 'staff_pw') {
        $u = (string)($_POST['user'] ?? ''); $pw = (string)($_POST['password'] ?? '');
        if (!isset(staff_users(false)[$u])) flash('Onbekende medewerker.', 'err');
        elseif (strlen($pw) < 8) flash('Een wachtwoord moet minstens 8 tekens hebben.', 'err');
        else { set_password($u, $pw); flash('Wachtwoord ingesteld voor ' . user_name($u) . '. Geef het persoonlijk door; ' . user_name($u) . ' kan het daarna zelf wijzigen.'); }
        go($back);
    }
    if ($act === 'staff_team') {
        $u = (string)($_POST['user'] ?? ''); $t = (string)($_POST['team'] ?? '');
        if (!isset(staff_users(false)[$u]) || !isset(TEAMS[$t])) flash('Kies een medewerker en een team.', 'err');
        else { sd_update('users.json', function ($d) use ($u, $t) { $d[$u]['team'] = $t; return $d; }); flash(user_name($u) . ' zit nu in ' . TEAMS[$t] . '.'); }
        go($back);
    }
    if ($act === 'staff_pin') {
        $u = (string)($_POST['user'] ?? ''); $pin = trim((string)($_POST['pin'] ?? ''));
        if (!isset(staff_users(false)[$u])) flash('Onbekende medewerker.', 'err');
        elseif ($pin !== '' && !preg_match('/^\d{4,6}$/', $pin)) flash('Een pincode is 4 tot 6 cijfers.', 'err');
        elseif ($pin !== '' && preg_match('/^(\d)\1+$|^(0123|1234|2345|3456|4567|5678|6789)/', $pin)) flash('Kies een minder voor de hand liggende pincode dan ' . $pin . '.', 'err');
        else { set_pin($u, $pin); flash($pin === '' ? 'Pincode gewist voor ' . user_name($u) . '.' : 'Pincode ingesteld voor ' . user_name($u) . '. Geef ze persoonlijk door.'); }
        go($back);
    }
    if ($act === 'kiosk_add') {
        $label = mb_substr(trim((string)($_POST['label'] ?? '')), 0, 40) ?: 'Toog-tablet';
        kiosk_register($label);
        flash('Dit toestel is nu de toog-tablet “' . $label . '”. Open ' . self_url('toog.php') . ' en zet het als startpagina.');
        go(self_url('toog.php'));
    }
    if ($act === 'kiosk_del') {
        $h = (string)($_POST['kiosk'] ?? '');
        sd_update('settings.json', function ($s) use ($h) { unset($s['kiosk'][$h]); return $s; });
        flash('Toog-tablet verwijderd. Dat toestel kan niet meer gebruikt worden om te klokken.'); go($back);
    }
    if ($act === 'staff_toggle') {
        $u = (string)($_POST['user'] ?? '');
        sd_update('users.json', function ($d) use ($u) { if (isset($d[$u]) && $d[$u]['role'] === 'staff') $d[$u]['active'] = !$d[$u]['active']; return $d; });
        flash('Status aangepast voor ' . user_name($u) . '.');
        go($back);
    }

    // --- aanvragen
    if ($act === 'req') {
        $rid = (string)($_POST['req'] ?? ''); $st = (string)($_POST['status'] ?? ''); $an = mb_substr(trim((string)($_POST['admin_note'] ?? '')), 0, 300);
        if (in_array($st, ['ok', 'nee'], true)) {
            sd_update('requests.json', function ($r) use ($rid, $st, $an) { foreach ($r as &$x) if ($x['id'] === $rid) { $x['status'] = $st; $x['admin_note'] = $an; $x['decided'] = date('c'); } unset($x); return $r; });
            flash($st === 'ok' ? 'Aanvraag goedgekeurd.' : 'Aanvraag afgewezen.');
        }
        go($back);
    }

    // --- prikbord
    if ($act === 'note_add') {
        $txt = mb_substr(trim((string)($_POST['text'] ?? '')), 0, 1000);
        if ($txt !== '') { sd_update('notes.json', function ($n) use ($txt) { $n[] = ['id' => sd_id('n'), 'text' => $txt, 'created' => date('c')]; return $n; }); flash('Bericht geplaatst.'); }
        go($back);
    }
    if ($act === 'isshin_record') {
        $rec = mb_substr(trim((string)($_POST['record'] ?? '')), 0, 120);
        sd_update('isshin.json', function ($d) use ($rec) { $d['record'] = $rec; $d['updated'] = date('c'); return $d; });
        flash($rec === '' ? 'Plaat van de dag gewist.' : 'Plaat van de dag: ' . $rec . '. Staat meteen op de ISSHIN-pagina.'); go($back);
    }
    if ($act === 'note_del') {
        $nid = (string)($_POST['note'] ?? '');
        sd_update('notes.json', function ($n) use ($nid) { return array_values(array_filter($n, fn($x) => $x['id'] !== $nid)); });
        flash('Bericht verwijderd.'); go($back);
    }

    // --- wifi & instellingen
    if ($act === 'ip_add') {
        $ip = trim((string)($_POST['ip'] ?? '')); $label = mb_substr(trim((string)($_POST['label'] ?? '')), 0, 60);
        $ipOnly = explode('/', $ip)[0];
        if (!filter_var($ipOnly, FILTER_VALIDATE_IP)) flash('Dat is geen geldig IP-adres.', 'err');
        else {
            sd_update('settings.json', function ($s) use ($ip, $label) {
                $s += ['allowed_ips' => [], 'admin_anywhere' => true];
                foreach ($s['allowed_ips'] as $r) if ($r['ip'] === $ip) return $s;
                $s['allowed_ips'][] = ['ip' => $ip, 'label' => $label ?: 'NANI-wifi', 'added' => date('c')];
                return $s;
            });
            flash('Netwerk toegevoegd. Personeel kan nu alleen nog via dit netwerk aanmelden en klokken.');
        }
        go($back);
    }
    if ($act === 'ip_del') {
        $ip = (string)($_POST['ip'] ?? '');
        sd_update('settings.json', function ($s) use ($ip) { $s['allowed_ips'] = array_values(array_filter($s['allowed_ips'] ?? [], fn($r) => $r['ip'] !== $ip)); return $s; });
        flash(lock_active() ? 'Netwerk verwijderd.' : 'Laatste netwerk verwijderd: het wifi-slot staat nu uit.', lock_active() ? 'ok' : 'warn'); go($back);
    }
    if ($act === 'report_cfg') {
        $mail = trim((string)($_POST['report_email'] ?? '')); $rev = trim((string)($_POST['google_review'] ?? ''));
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) { flash('Dat e-mailadres klopt niet.', 'err'); go($back); }
        if ($rev !== '' && !preg_match('#^https://#', $rev)) { flash('De reviewlink moet beginnen met https://', 'err'); go($back); }
        sd_update('settings.json', function ($x) use ($mail, $rev) { $x['report_email'] = $mail; $x['google_review'] = $rev; $x['report_off'] = empty($_POST['report_on']); return $x; });
        flash('Instellingen bewaard.'); go($back);
    }
    if ($act === 'ordering') {
        $on = !empty($_POST['on']);
        if ($on) {
            $todo = ordering_unchecked_dishes();
            if ($todo) { flash('Online bestellen kan nog niet aan: ' . count($todo) . ' gerechten hebben nog geen nagekeken allergenen (wettelijk verplicht). Vink ze af in Menu.', 'err'); go($back); }
        }
        sd_update('settings.json', function ($x) use ($on) { $x['online_ordering'] = $on; $x['online_ordering_log'][] = ['at' => date('c'), 'on' => $on, 'by' => current_user()['id'] ?? '?']; $x['online_ordering_log'] = array_slice($x['online_ordering_log'], -30); return $x; });
        flash($on ? 'Online bestellen staat aan op naniantwerp.be.' : 'Online bestellen staat uit. Gasten zien de melding om te bellen.', 'ok'); go($back);
    }
    if ($act === 'report_test') { $r = report_send(true); flash('Testrapport: ' . $r . '.', str_starts_with($r, 'verstuurd') ? 'ok' : 'err'); go($back); }
    if ($act === 'mail_test') {
        require_once dirname(__DIR__) . '/includes/order-lib.php';
        $to = trim((string)($_POST['to'] ?? ''));
        $ok = postmark_send($to, 'NANI · testmail', "Dit is een testmail van de NANI-website. Als je dit leest, werkt het versturen.", '<p style="font-family:Arial,sans-serif">Dit is een testmail van de NANI-website. Als je dit leest, werkt het versturen.</p>');
        flash($ok ? 'Testmail verstuurd naar ' . $to . '. Kijk ook in je spam.' : 'Testmail mislukt: ' . postmark_last_error(), $ok ? 'ok' : 'err'); go($back);
    }
    if ($act === 'admin_anywhere') {
        $on = !empty($_POST['on']);
        if (!$on && !on_restaurant_network()) flash('Je bent nu niet op de NANI-wifi. Zet dit uit vanuit de zaak, anders sluit je jezelf buiten.', 'err');
        else { sd_update('settings.json', function ($s) use ($on) { $s['admin_anywhere'] = $on; return $s; }); flash($on ? 'Admin kan nu overal aanmelden.' : 'Admin kan nu alleen via de NANI-wifi aanmelden.'); }
        go($back);
    }
    if ($act === 'admin_pw') {
        $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), users()['admin']['hash'])) flash('Je huidige wachtwoord klopt niet.', 'err');
        elseif (strlen($new) < 10) flash('Kies een wachtwoord van minstens 10 tekens.', 'err');
        elseif ($new !== ($_POST['again'] ?? '')) flash('De twee wachtwoorden zijn niet gelijk.', 'err');
        else { set_password('admin', $new); flash('Admin-wachtwoord gewijzigd.'); }
        go($back);
    }
    go($back);
}

/* ---------------------------------------------------------------- pages */
if ($p === 'status') app_status_json(true);
if (!isset($TABS[$p])) $p = 'overzicht';
page_open($TABS[$p], 'admin', $TABS, $p);
$today = date('Y-m-d');
$people = staff_users(false);
$areaOpts = function ($sel = '') { $o = ''; foreach (STAFF['areas'] as $k => $n) $o .= '<option value="' . e($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . e($n) . '</option>'; return $o; };
$userOpts = function ($sel = '', $blank = '') use ($people) { $o = $blank !== '' ? '<option value="">' . e($blank) . '</option>' : ''; foreach ($people as $k => $u) if ($u['active'] || $k === $sel) $o .= '<option value="' . e($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . e($u['name']) . '</option>'; return $o; };

if (NANI_DATA_OUTSIDE && ($__left = nani_data_leftovers())) echo '<p class="flash flash-warn">De gegevens zijn verhuisd naar de map nani-data buiten de webmap. Er staan nog ' . $__left . ' oude bestanden in site/data en site/staff/data: kijk na of alles klopt (bestellingen, personeel, HACCP) en verwijder ze dan via Hostinger File Manager.</p>';
if (!NANI_DATA_OUTSIDE) echo '<p class="flash flash-warn">De gegevens (bestellingen, personeel, HACCP) staan nog in de webmap en zijn enkel beschermd door .htaccess. Maak een lege map <strong>nani-data</strong> naast public_html (zie README). De site gebruikt ze dan vanzelf.</p>';
if (!lock_active()) echo '<p class="flash flash-warn">Het wifi-slot staat nog uit: personeel kan nu van overal aanmelden. Zet het aan bij <a href="' . e(self_url('admin.php', 'instellingen')) . '">Wifi &amp; instellingen</a> terwijl je in de zaak bent.</p>';

if ($p === 'overzicht') {
    $per = clock_periods();
    echo '<p class="lbl brass">' . e(nl_date($today)) . '</p><h1 class="h">Overzicht</h1>' . app_install_card() . today_todo_card(true) . '<div class="grid2">';
    echo '<section class="card"><h2 class="h2">Nu ingeklokt</h2>';
    $any = false; echo '<ul class="shifts">';
    foreach ($people as $id => $u) { $list = $per[$id] ?? []; $last = end($list); if ($last && $last['open']) { $any = true;
        echo '<li><div><strong>' . e($u['name']) . '</strong><span>sinds ' . e(nl_short($last['in']['at']) . ' ' . hhmm($last['in']['at'])) . ' · ' . e(area_name($last['in']['area'] ?? '')) . '</span></div>'
           . (stale($last) ? '<span class="status st-nee">Vergeten uit te klokken?</span>' : ($last['on_break'] ? '<span class="status st-open">Pauze</span>' : '<span class="status st-ok" data-tick="' . (time() - open_worked($last)) . '"></span>')) . '</li>'; } }
    echo '</ul>'; if (!$any) echo '<p class="quiet">Niemand ingeklokt.</p>'; echo '</section>';
    $todayShifts = array_filter(shifts(), fn($s) => $s['date'] === $today);
    echo '<section class="card"><h2 class="h2">Rooster vandaag</h2>';
    if (!$todayShifts) echo '<p class="quiet">Geen shifts ingepland vandaag.</p>';
    else { echo '<ul class="shifts">'; foreach ($todayShifts as $s) echo '<li><div><strong>' . e($s['user'] ? user_name($s['user']) : 'Open shift') . '</strong><span>' . e($s['start'] . '–' . $s['end']) . ' · ' . e(area_name($s['area'])) . '</span></div></li>'; echo '</ul>'; }
    echo '</section></div>';
    $ws = week_start(); $h = hours_between($ws, date('Y-m-d', strtotime($ws . ' +7 days')));
    $openReq = count(array_filter(requests_all(), fn($r) => $r['status'] === 'open'));
    echo '<div class="grid2"><section class="card"><h2 class="h2">Uren deze week</h2><table class="tbl"><tbody>';
    foreach ($people as $id => $u) if ($u['active']) echo '<tr><td>' . e($u['name']) . '</td><td class="num">' . e(hm($h[$id]['total'] ?? 0)) . '</td></tr>';
    echo '</tbody></table><p><a class="btn-text" href="' . e(self_url('admin.php', 'uren')) . '">Alle uren →</a></p></section>';
    $newEv = count(array_filter(events_all(), fn($e) => $e['status'] === 'new'));
    echo '<section class="card"><h2 class="h2">Aanvragen</h2><p class="big">' . $openReq . ' open</p>' . ($newEv ? '<p class="flash flash-warn">' . $newEv . ' nieuwe aanvraag/aanvragen voor groepen &amp; events. <a href="' . e(self_url('admin.php', 'events')) . '">Bekijken</a></p>' : '') . '<p><a class="btn-text" href="' . e(self_url('admin.php', 'aanvragen')) . '">Bekijken →</a></p>';
    $noPw = array_filter($people, fn($u) => $u['active'] && empty($u['hash']));
    if ($noPw) echo '<p class="flash flash-warn">Nog geen wachtwoord: ' . e(implode(', ', array_column($noPw, 'name'))) . '. <a href="' . e(self_url('admin.php', 'personeel')) . '">Instellen</a></p>';
    echo '</section></div>';
}

if ($p === 'klok') {
    $fu = (string)($_GET['user'] ?? ''); $from = $_GET['from'] ?? week_start(); $to = $_GET['to'] ?? $today;
    if (!valid_date($from)) $from = week_start(); if (!valid_date($to)) $to = $today;
    echo '<h1 class="h">Prikklok</h1><p class="quiet">Elke registratie blijft bewaard. Verwijderen zet er een streep door met jouw reden; een correctie voeg je toe als nieuwe regel.</p>';
    echo '<form method="get" class="filters" action="' . e(self_url('admin.php')) . '"><input type="hidden" name="p" value="klok">'
       . '<label><span class="lbl">Medewerker</span><select class="in" name="user">' . $userOpts($fu, 'Iedereen') . '</select></label>'
       . '<label><span class="lbl">Van</span><input class="in" type="date" name="from" value="' . e($from) . '"></label>'
       . '<label><span class="lbl">Tot en met</span><input class="in" type="date" name="to" value="' . e($to) . '"></label>'
       . '<button class="btn btn-line btn-sm">Toon</button></form>';
    $rows = array_filter(clock_entries(), fn($en) => ($fu === '' || $en['user'] === $fu) && substr($en['at'], 0, 10) >= $from && substr($en['at'], 0, 10) <= $to);
    echo '<section class="card scroll"><table class="tbl log-tbl"><thead><tr><th>Wanneer</th><th>Wie</th><th>Wat</th><th>Zone</th><th>Bron</th><th>Netwerk</th><th></th></tr></thead><tbody>';
    if (!$rows) echo '<tr><td colspan="7" class="quiet">Geen registraties in deze periode.</td></tr>';
    foreach (array_reverse($rows) as $en) {
        echo '<tr class="' . ($en['void'] ? 'void' : '') . '"><td>' . e(nl_short($en['at']) . ' ' . hhmm($en['at'])) . '</td><td>' . e(user_name($en['user'])) . '</td><td>' . e(clock_label($en['type'])) . '</td><td>' . e(area_name($en['area'] ?? '')) . '</td>'
           . '<td>' . ($en['source'] === 'admin' ? 'Admin-correctie<br><span class="small quiet">' . e($en['note']) . ' · ingevoerd ' . e(nl_short($en['logged']) . ' ' . hhmm($en['logged'])) . '</span>' : 'Zelf' . (!empty($en['note']) ? '<br><span class="small quiet">' . e($en['note']) . '</span>' : '')) . '</td>'
           . '<td class="small">' . e($en['ip'] ?? '') . '</td><td>';
        if ($en['void']) echo '<span class="tag">verwijderd ' . e(nl_short($en['void']['logged'])) . ': ' . e($en['void']['reason']) . '</span>';
        else echo '<details class="void-form"><summary class="btn btn-sm btn-line">Verwijderen</summary><form method="post" action="' . e(self_url('admin.php', 'klok', ['user' => $fu, 'from' => $from, 'to' => $to])) . '">' . csrf_field()
           . '<input type="hidden" name="act" value="void"><input type="hidden" name="entry" value="' . e($en['id']) . '"><label class="lbl" for="r_' . e($en['id']) . '">Reden</label><input class="in" id="r_' . e($en['id']) . '" name="reason" required maxlength="200" placeholder="bv. dubbel geklikt"><button class="btn btn-sm btn-danger">Bevestig</button></form></details>';
        echo '</td></tr>';
    }
    echo '</tbody></table></section>';
    echo '<section class="card"><h2 class="h2">Correctie toevoegen</h2><p class="small quiet">Voor wie vergat in of uit te klokken. De correctie wordt gemarkeerd als admin-correctie.</p>'
       . '<form method="post" class="form grid-form" action="' . e(self_url('admin.php', 'klok', ['user' => $fu, 'from' => $from, 'to' => $to])) . '">' . csrf_field() . '<input type="hidden" name="act" value="add">'
       . '<label><span class="lbl">Medewerker</span><select class="in" name="user" required>' . $userOpts($fu) . '</select></label>'
       . '<label><span class="lbl">In of uit</span><select class="in" name="type"><option value="in">In</option><option value="pause">Pauze start</option><option value="resume">Pauze einde</option><option value="out">Uit</option></select></label>'
       . '<label><span class="lbl">Datum</span><input class="in" type="date" name="date" value="' . e($today) . '" required></label>'
       . '<label><span class="lbl">Uur</span><input class="in" type="time" name="time" required></label>'
       . '<label><span class="lbl">Zone</span><select class="in" name="area">' . $areaOpts() . '</select></label>'
       . '<label class="span2"><span class="lbl">Reden</span><input class="in" name="reason" required maxlength="200" placeholder="bv. vergeten uit te klokken, bevestigd door Olivier"></label>'
       . '<button class="btn btn-brass">Voeg toe</button></form></section>';
}

if ($p === 'uren') {
    $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-t');
    if (!valid_date($from)) $from = date('Y-m-01'); if (!valid_date($to)) $to = date('Y-m-t');
    $toEx = date('Y-m-d', strtotime($to . ' +1 day'));
    $h = hours_between($from, $toEx);
    echo '<h1 class="h">Uren</h1><form method="get" class="filters" action="' . e(self_url('admin.php')) . '"><input type="hidden" name="p" value="uren">'
       . '<label><span class="lbl">Van</span><input class="in" type="date" name="from" value="' . e($from) . '"></label>'
       . '<label><span class="lbl">Tot en met</span><input class="in" type="date" name="to" value="' . e($to) . '"></label>'
       . '<button class="btn btn-line btn-sm">Toon</button>'
       . '<a class="btn btn-brass btn-sm" href="' . e(self_url('admin.php', 'export', ['from' => $from, 'to' => $to])) . '">Download CSV (Excel)</a></form>';
    echo '<section class="card scroll"><table class="tbl"><thead><tr><th>Medewerker</th><th class="num">Totaal</th><th class="num">Decimaal</th><th class="num">Dagen gewerkt</th></tr></thead><tbody>';
    foreach ($people as $id => $u) echo '<tr><td>' . e($u['name']) . ($u['active'] ? '' : ' <span class="tag">inactief</span>') . '</td><td class="num">' . e(hm($h[$id]['total'] ?? 0)) . '</td><td class="num">' . e(dec_hours($h[$id]['total'] ?? 0)) . '</td><td class="num">' . count($h[$id]['days'] ?? []) . '</td></tr>';
    echo '</tbody></table>';
    $missing = []; foreach (clock_periods() as $uid => $list) foreach ($list as $pp) {
        $day = substr(($pp['in'] ?? $pp['out'])['at'], 0, 10);
        if ($day >= $from && $day < $toEx && (($pp['open'] && stale($pp)) || !$pp['in'])) $missing[] = [$uid, $day, $pp['in'] ? 'geen uitklok' : 'uitklok zonder inklok'];
    }
    if ($missing) { echo '<p class="flash flash-warn">Niet meegeteld, eerst corrigeren bij Prikklok: '; foreach ($missing as $m) echo e(user_name($m[0]) . ' ' . nl_short($m[1]) . ' (' . $m[2] . ')') . '; '; echo '</p>'; }
    echo '<p class="small quiet">Uren tellen op de dag van inklokken. Open shifts (nog ingeklokt) tellen niet mee.</p></section>';
}

if ($p === 'rooster') {
    $ws = week_start($_GET['week'] ?? null); if (!valid_date($ws)) $ws = week_start();
    $we = date('Y-m-d', strtotime($ws . ' +7 days'));
    echo '<h1 class="h">Rooster</h1><div class="weeknav"><a class="btn btn-sm btn-line" href="' . e(self_url('admin.php', 'rooster', ['week' => date('Y-m-d', strtotime($ws . ' -7 days'))])) . '">← Vorige</a><span>Week van ' . e(nl_date($ws, false)) . '</span><a class="btn btn-sm btn-line" href="' . e(self_url('admin.php', 'rooster', ['week' => $we])) . '">Volgende →</a></div>';
    echo '<section class="card"><h2 class="h2">Shift toevoegen</h2><form method="post" class="form grid-form" action="' . e(self_url('admin.php', 'rooster', ['week' => $ws])) . '">' . csrf_field() . '<input type="hidden" name="act" value="shift_add">'
       . '<label><span class="lbl">Datum</span><input class="in" type="date" name="date" value="' . e(max($ws, $today)) . '" required></label>'
       . '<label><span class="lbl">Begin</span><input class="in" type="time" name="start" value="16:30" required></label>'
       . '<label><span class="lbl">Einde</span><input class="in" type="time" name="end" value="22:30" required></label>'
       . '<label><span class="lbl">Zone</span><select class="in" name="area">' . $areaOpts() . '</select></label>'
       . '<label><span class="lbl">Medewerker</span><select class="in" name="user">' . $userOpts('', 'Open shift (personeel kiest)') . '</select></label>'
       . '<label><span class="lbl">Herhaal</span><select class="in" name="weeks"><option value="1">Eenmalig</option>' . implode('', array_map(fn($n) => '<option value="' . $n . '">' . $n . ' weken</option>', range(2, 12))) . '</select></label>'
       . '<label class="span2"><span class="lbl">Notitie</span><input class="in" name="note" maxlength="120" placeholder="bv. groep van 20 om 19:00"></label>'
       . '<button class="btn btn-brass">Voeg toe</button></form></section>';
    for ($i = 0; $i < 7; $i++) {
        $d = date('Y-m-d', strtotime($ws . " +$i days")); $list = array_filter(shifts(), fn($s) => $s['date'] === $d);
        echo '<section class="card day"><h2 class="h2">' . e(ucfirst(nl_date($d))) . '</h2>';
        if (!$list) { echo '<p class="quiet small">Geen shifts.</p></section>'; continue; }
        echo '<ul class="shifts">';
        foreach ($list as $s) echo '<li><div><strong>' . e($s['start'] . '–' . $s['end']) . ' · ' . e(area_name($s['area'])) . '</strong><span>' . e($s['note']) . '</span></div><div class="row-actions">'
            . '<form method="post" action="' . e(self_url('admin.php', 'rooster', ['week' => $ws])) . '">' . csrf_field() . '<input type="hidden" name="act" value="shift_assign"><input type="hidden" name="shift" value="' . e($s['id']) . '"><select class="in in-sm" name="user" onchange="this.form.submit()" aria-label="Medewerker">' . $userOpts($s['user'] ?? '', 'Open shift') . '</select></form>'
            . '<form method="post" action="' . e(self_url('admin.php', 'rooster', ['week' => $ws])) . '" data-confirm="Deze shift verwijderen?">' . csrf_field() . '<input type="hidden" name="act" value="shift_del"><input type="hidden" name="shift" value="' . e($s['id']) . '"><button class="btn btn-sm btn-line">Verwijder</button></form></div></li>';
        echo '</ul></section>';
    }
}

if ($p === 'personeel') {
    echo '<h1 class="h">Personeel</h1><section class="card scroll"><table class="tbl"><thead><tr><th>Naam</th><th>Login</th><th>Team</th><th>Wachtwoord</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($people as $id => $u) {
        $tm = user_team($u); $tOpts = ''; foreach (TEAMS as $tk => $tl) $tOpts .= '<option value="' . $tk . '"' . ($tk === $tm ? ' selected' : '') . '>' . e($tl) . '</option>';
        echo '<tr><td><strong>' . e($u['name']) . '</strong></td><td class="small">' . e($id) . '</td>'
           . '<td><form method="post" class="row-actions" action="' . e(self_url('admin.php', 'personeel')) . '">' . csrf_field() . '<input type="hidden" name="act" value="staff_team"><input type="hidden" name="user" value="' . e($id) . '"><select class="in in-sm" name="team" aria-label="Team van ' . e($u['name']) . '" onchange="this.form.submit()">' . $tOpts . '</select><noscript><button class="btn btn-sm btn-line">OK</button></noscript></form></td><td>' . (empty($u['hash']) ? '<span class="status st-nee">Nog niet ingesteld</span>' : '<span class="small quiet">ingesteld ' . e(isset($u['pw_changed']) ? nl_short($u['pw_changed']) : '') . '</span>') . '</td>'
           . '<td>' . ($u['active'] ? '<span class="status st-ok">Actief</span>' : '<span class="status">Inactief</span>') . '</td><td><div class="row-actions">'
           . '<details class="void-form"><summary class="btn btn-sm btn-line">Wachtwoord</summary><form method="post" action="' . e(self_url('admin.php', 'personeel')) . '">' . csrf_field() . '<input type="hidden" name="act" value="staff_pw"><input type="hidden" name="user" value="' . e($id) . '"><label class="lbl" for="pw_' . e($id) . '">Nieuw wachtwoord voor ' . e($u['name']) . '</label><input class="in" id="pw_' . e($id) . '" name="password" type="text" minlength="8" required autocomplete="off"><button class="btn btn-sm btn-brass">Opslaan</button></form></details>'
           . '<details class="void-form"><summary class="btn btn-sm btn-line">Pincode' . (!empty($u['pin']) ? ' ✓' : '') . '</summary><form method="post" action="' . e(self_url('admin.php', 'personeel')) . '">' . csrf_field() . '<input type="hidden" name="act" value="staff_pin"><input type="hidden" name="user" value="' . e($id) . '"><label class="lbl" for="pin_' . e($id) . '">Pincode voor de toog-tablet (4–6 cijfers, leeg = wissen)</label><input class="in" id="pin_' . e($id) . '" name="pin" inputmode="numeric" maxlength="6" autocomplete="off"><button class="btn btn-sm btn-brass">Opslaan</button></form></details>'
           . '<form method="post" action="' . e(self_url('admin.php', 'personeel')) . '">' . csrf_field() . '<input type="hidden" name="act" value="staff_toggle"><input type="hidden" name="user" value="' . e($id) . '"><button class="btn btn-sm btn-line">' . ($u['active'] ? 'Op inactief' : 'Activeer') . '</button></form></div></td></tr>';
    }
    echo '</tbody></table><p class="small quiet">Inactief: kan niet meer aanmelden, maar alle uren blijven bewaard.</p></section>'
       . '<section class="card"><h2 class="h2">Medewerker toevoegen</h2><form method="post" class="form inline" action="' . e(self_url('admin.php', 'personeel')) . '">' . csrf_field() . '<input type="hidden" name="act" value="staff_add"><label class="lbl" for="nn">Voornaam</label><input class="in" id="nn" name="name" required maxlength="40"><button class="btn btn-brass">Toevoegen</button></form></section>';
}

if ($p === 'aanvragen') {
    echo '<h1 class="h">Aanvragen</h1>';
    $all = requests_all();
    if (!$all) echo '<section class="card"><p class="quiet">Nog geen aanvragen.</p></section>';
    foreach ($all as $r) {
        echo '<section class="card req"><div class="req-head"><div><strong>' . e(user_name($r['user'])) . ' · ' . e(REQ_TYPES[$r['type']]) . '</strong><p>' . e(nl_date($r['from'])) . ($r['to'] !== $r['from'] ? ' t/m ' . e(nl_date($r['to'])) : '') . '</p></div><span class="status st-' . e($r['status']) . '">' . e(REQ_STATUS[$r['status']]) . '</span></div>'
           . ($r['note'] ? '<p>' . nl2br(e($r['note'])) . '</p>' : '') . '<p class="small quiet">Ingediend ' . e(nl_short($r['created'])) . (!empty($r['admin_note']) ? ' · Jouw antwoord: ' . e($r['admin_note']) : '') . '</p>';
        if ($r['status'] === 'open') echo '<form method="post" class="form inline" action="' . e(self_url('admin.php', 'aanvragen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="req"><input type="hidden" name="req" value="' . e($r['id']) . '">'
           . '<label class="lbl" for="an_' . e($r['id']) . '">Antwoord (optioneel)</label><input class="in" id="an_' . e($r['id']) . '" name="admin_note" maxlength="300"><div class="row-actions"><button class="btn btn-sm btn-brass" name="status" value="ok">Goedkeuren</button><button class="btn btn-sm btn-line" name="status" value="nee">Afwijzen</button></div></form>';
        echo '</section>';
    }
}

if ($p === 'prikbord') {
    $rec = sd_read('isshin.json', [])['record'] ?? '';
    echo '<h1 class="h">Prikbord</h1><section class="card"><h2 class="h2">ISSHIN · plaat van de dag</h2><form method="post" class="form inline" action="' . e(self_url('admin.php', 'prikbord')) . '">' . csrf_field() . '<input type="hidden" name="act" value="isshin_record"><label class="lbl" for="rec">Artiest · album (staat op de ISSHIN-pagina)</label><input class="in" id="rec" name="record" maxlength="120" value="' . e($rec) . '" placeholder="[artiest · album]"><button class="btn btn-brass">Bewaar</button></form></section>';
    echo '<section class="card"><form method="post" class="form" action="' . e(self_url('admin.php', 'prikbord')) . '">' . csrf_field() . '<input type="hidden" name="act" value="note_add">'
       . '<label class="lbl" for="nt">Nieuw bericht voor het team</label><textarea class="in" id="nt" name="text" rows="3" maxlength="1000" required placeholder="bv. Zaterdag groep van 24 om 19:30. Iedereen om 17:00 binnen."></textarea><button class="btn btn-brass">Plaatsen</button></form></section>';
    foreach (notes_all() as $n) echo '<section class="card note"><p>' . nl2br(e($n['text'])) . '</p><div class="req-head"><span class="small quiet">' . e(nl_short($n['created']) . ' ' . hhmm($n['created'])) . '</span><form method="post" action="' . e(self_url('admin.php', 'prikbord')) . '" data-confirm="Dit bericht verwijderen?">' . csrf_field() . '<input type="hidden" name="act" value="note_del"><input type="hidden" name="note" value="' . e($n['id']) . '"><button class="btn btn-sm btn-line">Verwijder</button></form></div></section>';
}

if ($p === 'menu') menu_page();
if ($p === 'bestellingen') kitchen_admin_page();
if ($p === 'haccp') haccp_admin_page();
if ($p === 'cursus') course_admin_page();
if ($p === 'voorraad') stock_admin_page();
if ($p === 'dashboard') dash_page();
if ($p === 'events') events_page();

if ($p === 'rapport') {
    $st = settings(); $ws = date('Y-m-d', strtotime(week_start() . ' -7 days'));
    [$sub, $txt, $html] = report_build($ws);
    echo '<h1 class="h">Weekrapport</h1><p class="quiet">Elke maandag vanaf 07:00 krijg je dit rapport over de vorige week (maandag tot zondag) in je mailbox.</p>';
    echo '<section class="card"><h2 class="h2">Instellingen</h2><form method="post" class="form" action="' . e(self_url('admin.php', 'rapport')) . '">' . csrf_field() . '<input type="hidden" name="act" value="report_cfg">'
       . '<label class="lbl" for="rm">Naar welk e-mailadres?</label><input class="in" id="rm" type="email" name="report_email" value="' . e($st['report_email'] ?? '') . '" placeholder="' . e(SITE['email']) . '">'
       . '<label class="chip chip-wide"><input type="checkbox" name="report_on" value="1"' . (empty($st['report_off']) ? ' checked' : '') . '><span>Weekrapport versturen</span></label>'
       . '<label class="lbl" for="gr">Google-reviewlink (voor de mails na een bestelling)</label><input class="in" id="gr" name="google_review" value="' . e($st['google_review'] ?? '') . '" placeholder="https://g.page/r/…/review">'
       . '<p class="small quiet">Deze link vind je in je Google Bedrijfsprofiel onder “Vraag om reviews”. Zolang hij leeg is, sturen we geen reviewvraag.</p>'
       . '<button class="btn btn-brass">Bewaar</button></form>'
       . '<form method="post" action="' . e(self_url('admin.php', 'rapport')) . '">' . csrf_field() . '<input type="hidden" name="act" value="report_test"><button class="btn btn-line btn-sm">Stuur nu een testrapport</button></form>'
       . '<p class="small quiet">Automatisch versturen: zet bij je webhost een cron job op maandag 07:00 naar <span class="mono">' . e(site_host() . BASE . '/staff/cron.php?key=…') . '</span> (de sleutel staat in staff/includes/config.php). Zonder cron job gaat het rapport mee met het eerste bezoek aan het personeelsplatform vanaf maandag 07:00.</p>';
    $log = array_reverse($st['report_log'] ?? []);
    if ($log) { echo '<ul class="log">'; foreach (array_slice($log, 0, 6) as $l) echo '<li><span class="t">' . e(nl_short($l['at']) . ' ' . hhmm($l['at'])) . '</span><span>week van ' . e(nl_short($l['week'])) . ($l['test'] ? ' · test' : '') . '</span>' . ($l['ok'] ? '<span class="status st-ok">verstuurd</span>' : '<span class="status st-nee">mislukt</span>') . '</li>'; echo '</ul>'; }
    require_once dirname(__DIR__) . '/includes/order-lib.php'; mail_config_load();
    $chk = [
        ['PHP-extensie curl', function_exists('curl_init'), 'Lokaal: start de site met start-local.bat (zet curl aan). Op de hosting: vraag de host om curl.'],
        ['PHP-extensie openssl', extension_loaded('openssl'), 'Nodig voor https. Lokaal: start-local.bat zet dit aan.'],
        ['Postmark-sleutel', MAIL['postmark_token'] !== '', 'Vul postmark_token in, in includes/mail-config.php.'],
    ];
    echo '</section><section class="card"><h2 class="h2">E-mail testen</h2><p class="small quiet">Bevestigingsmails, bedankmails, eventaanvragen en dit rapport gaan via Postmark, vanaf ' . e(MAIL['sender_email']) . '. Dat adres moet in Postmark bevestigd zijn (Sender Signatures).</p><ul class="log">';
    foreach ($chk as [$n, $ok, $fix]) echo '<li><span>' . e($n) . '</span>' . ($ok ? '<span class="status st-ok">in orde</span>' : '<span class="status st-nee">ontbreekt</span><span class="small quiet">' . e($fix) . '</span>') . '</li>';
    echo '</ul><form method="post" class="form inline" action="' . e(self_url('admin.php', 'rapport')) . '">' . csrf_field() . '<input type="hidden" name="act" value="mail_test"><label class="lbl" for="mt">Stuur een testmail naar</label><input class="in" id="mt" type="email" name="to" required value="' . e($st['report_email'] ?? SITE['email']) . '"><button class="btn btn-line btn-sm">Stuur testmail</button></form>';
    echo '</section><section class="card"><h2 class="h2">Voorbeeld: ' . e($sub) . '</h2><div class="report-preview">' . preg_replace('#</?(html|body)[^>]*>|<!DOCTYPE[^>]*>#i', '', $html) . '</div></section>';
}

if ($p === 'instellingen') {
    $s = settings(); $ip = client_ip(); $here = on_restaurant_network() && lock_active();
    echo '<h1 class="h">Wifi &amp; instellingen</h1><section class="card"><h2 class="h2">Wifi-slot</h2>'
       . '<p>Het platform herkent de NANI-wifi aan het publieke internetadres van jullie router. Personeel kan alleen aanmelden en klokken vanaf een toegelaten adres.</p>'
       . '<p class="lbl">Jouw adres nu</p><p class="big mono">' . e($ip) . '</p>';
    if (!$here) echo '<form method="post" class="form inline" action="' . e(self_url('admin.php', 'instellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="ip_add"><input type="hidden" name="ip" value="' . e($ip) . '"><input type="hidden" name="label" value="NANI-wifi">'
       . '<p class="small">Ben je nu in de zaak, verbonden met de NANI-wifi (niet met mobiele data)? Dan:</p><button class="btn btn-brass">Sta dit netwerk toe</button></form>';
    else echo '<p class="flash flash-ok">Je bent verbonden met een toegelaten netwerk.</p>';
    echo '<h3 class="lbl" style="margin-top:24px">Toegelaten netwerken</h3>';
    if (!$s['allowed_ips']) echo '<p class="quiet">Geen. Het slot staat uit.</p>';
    else { echo '<ul class="shifts">'; foreach ($s['allowed_ips'] as $r) echo '<li><div><strong class="mono">' . e($r['ip']) . '</strong><span>' . e($r['label']) . ' · toegevoegd ' . e(nl_short($r['added'])) . '</span></div><form method="post" action="' . e(self_url('admin.php', 'instellingen')) . '" data-confirm="Dit netwerk verwijderen?">' . csrf_field() . '<input type="hidden" name="act" value="ip_del"><input type="hidden" name="ip" value="' . e($r['ip']) . '"><button class="btn btn-sm btn-line">Verwijder</button></form></li>'; echo '</ul>'; }
    echo '<details><summary class="btn-text">Adres handmatig toevoegen</summary><form method="post" class="form inline" action="' . e(self_url('admin.php', 'instellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="ip_add"><label class="lbl" for="mip">IP-adres of bereik (bv. 81.82.83.84 of 2a02:1810::/32)</label><input class="in mono" id="mip" name="ip" required><label class="lbl" for="mlb">Naam</label><input class="in" id="mlb" name="label" placeholder="bv. ISSHIN-wifi"><button class="btn btn-line btn-sm">Toevoegen</button></form></details>'
       . '<p class="small quiet">Tip: vraag jullie internetprovider om een vast IP-adres. Verandert het adres, dan kan personeel niet meer aanmelden tot je het nieuwe adres hier toevoegt.</p></section>';
    $ks = $s['kiosk'] ?? [];
    echo '<section class="card"><h2 class="h2">Toog-tablet</h2><p>Eén gedeelde tablet aan de toog: personeel tikt hun naam, typt hun pincode en klokt in, neemt pauze of klokt uit. Werkt alleen op een toestel dat je hier registreert, en alleen op de NANI-wifi.</p>'
       . (kiosk_ok() ? '<p class="flash flash-ok">Dit toestel is een toog-tablet. <a href="' . e(self_url('toog.php')) . '">Open de toog-pagina</a></p>' : '<form method="post" class="form inline" action="' . e(self_url('admin.php', 'instellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="kiosk_add"><label class="lbl" for="kl">Naam van dit toestel</label><input class="in" id="kl" name="label" placeholder="bv. iPad toog" maxlength="40"><button class="btn btn-brass">Maak van dit toestel de toog-tablet</button></form><p class="small quiet">Doe dit op de tablet zelf: meld je daar aan als admin en tik op de knop.</p>');
    if ($ks) { echo '<ul class="shifts">'; foreach ($ks as $h => $k) echo '<li><div><strong>' . e($k['label']) . '</strong><span>geregistreerd ' . e(nl_short($k['added'])) . '</span></div><form method="post" action="' . e(self_url('admin.php', 'instellingen')) . '" data-confirm="Deze tablet verwijderen?">' . csrf_field() . '<input type="hidden" name="act" value="kiosk_del"><input type="hidden" name="kiosk" value="' . e($h) . '"><button class="btn btn-sm btn-line">Verwijder</button></form></li>'; echo '</ul>'; }
    echo '</section>';
    echo '<section class="card"><h2 class="h2">Admin van buitenaf</h2><p>' . ($s['admin_anywhere'] ? 'Nu kan de admin overal aanmelden (thuis, onderweg). Personeel blijft beperkt tot de wifi.' : 'Nu kan ook de admin alleen via de NANI-wifi aanmelden.') . '</p>'
       . '<form method="post" action="' . e(self_url('admin.php', 'instellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="admin_anywhere"><input type="hidden" name="on" value="' . ($s['admin_anywhere'] ? '' : '1') . '"><button class="btn btn-line btn-sm">' . ($s['admin_anywhere'] ? 'Admin ook beperken tot wifi' : 'Admin overal toelaten') . '</button></form></section>';
    echo '<section class="card"><h2 class="h2">Admin-wachtwoord wijzigen</h2><form method="post" class="form" action="' . e(self_url('admin.php', 'instellingen')) . '">' . csrf_field() . '<input type="hidden" name="act" value="admin_pw">'
       . '<label class="lbl" for="ac">Huidig wachtwoord</label><input class="in" type="password" id="ac" name="current" required autocomplete="current-password">'
       . '<label class="lbl" for="an">Nieuw wachtwoord (min. 10 tekens)</label><input class="in" type="password" id="an" name="new" minlength="10" required autocomplete="new-password">'
       . '<label class="lbl" for="aa">Nog eens</label><input class="in" type="password" id="aa" name="again" minlength="10" required autocomplete="new-password">'
       . '<button class="btn btn-brass">Opslaan</button></form></section>';
}

page_close();
