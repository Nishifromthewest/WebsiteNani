<?php
/**
 * core.php — storage, login, network lock and helpers for the staff platform.
 *
 * Storage: JSON files in staff/data/ (no database needed).
 *   clock.jsonl  prikklok — APPEND-ONLY. Every clock-in/out is one line and is never rewritten.
 *                Staff can only add lines. The admin "removes" an entry by appending a void line
 *                (with reason), and corrects by appending an admin line. Nothing is ever erased,
 *                so the full history stays readable.
 *   users.json, shifts.json, requests.json, notes.json, settings.json, attempts.json
 */
require_once dirname(__DIR__, 2) . '/includes/site.php';   // timezone, e(), BRAND, mon(), icon()
require_once dirname(__DIR__, 2) . '/includes/paths.php';
// staff/includes/config.php (git-ignored) wins when it exists. Without it (e.g. a fresh Git deploy) the
// platform runs on safe defaults, with its two secrets generated once into nani-data/staff/secrets.json.
if (is_file(__DIR__ . '/config.php')) require_once __DIR__ . '/config.php';
else define('STAFF', staff_default_config());

function staff_default_config()
{
    $f = NANI_STAFF_DATA . '/secrets.json';
    $sec = json_decode((string)@file_get_contents($f), true) ?: [];
    if (empty($sec['setup_code']) || empty($sec['cron_key'])) {
        $sec += ['setup_code' => strtoupper(bin2hex(random_bytes(4))), 'cron_key' => bin2hex(random_bytes(16))];
        if (!is_dir(NANI_STAFF_DATA)) @mkdir(NANI_STAFF_DATA, 0750, true);
        @file_put_contents($f, json_encode($sec, JSON_PRETTY_PRINT) . "\n", LOCK_EX); @chmod($f, 0640);
    }
    return [
        'setup_code' => $sec['setup_code'], 'cron_key' => $sec['cron_key'],
        'seed_users' => ['olivier' => 'Olivier', 'nicole' => 'Nicole', 'hajar' => 'Hajar', 'mie' => 'Mie'],
        'areas' => ['zaal' => 'Zaal', 'keuken' => 'Keuken', 'bar' => 'Bar', 'isshin' => 'ISSHIN'],
        'trust_proxy_header' => false, 'session_hours' => 12, 'release_hours' => 24, 'max_shift_hours' => 14,
    ];
}

require_once dirname(__DIR__, 2) . '/includes/paths.php';
const STAFF_DATA = NANI_STAFF_DATA;

/* ------------------------------------------------------------------ storage */

function sd_path($name) { return STAFF_DATA . '/' . $name; }

function sd_read($name, $default = [])
{
    $f = sd_path($name);
    if (!is_file($f)) return $default;
    $h = fopen($f, 'r'); if (!$h) return $default;
    flock($h, LOCK_SH); $raw = stream_get_contents($h); flock($h, LOCK_UN); fclose($h);
    $v = json_decode($raw, true);
    return is_array($v) ? $v : $default;
}

/** Read-modify-write under an exclusive lock. $fn receives the data and returns the new data. */
function sd_update($name, callable $fn, $default = [])
{
    sd_ensure_dir();
    $h = fopen(sd_path($name), 'c+');
    if (!$h) throw new RuntimeException('Kan ' . $name . ' niet openen');
    flock($h, LOCK_EX);
    $raw = stream_get_contents($h);
    $data = json_decode($raw, true); if (!is_array($data)) $data = $default;
    $result = null;
    $new = $fn($data, $result);
    ftruncate($h, 0); rewind($h);
    fwrite($h, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    fflush($h); flock($h, LOCK_UN); fclose($h);
    return $new;
}

function sd_ensure_dir()
{
    if (!is_dir(STAFF_DATA)) mkdir(STAFF_DATA, 0750, true);
    if (!is_file(STAFF_DATA . '/.htaccess')) file_put_contents(STAFF_DATA . '/.htaccess', "Require all denied\nDeny from all\n");
    if (!is_file(STAFF_DATA . '/index.html')) file_put_contents(STAFF_DATA . '/index.html', '');
}

function sd_id($prefix) { return $prefix . '_' . date('ymd') . '_' . bin2hex(random_bytes(4)); }

/* ------------------------------------------------------------------ users */

function users()
{
    $u = sd_read('users.json', []);
    if (!$u) {   // first run: seed the team + an admin account without password
        $u = sd_update('users.json', function ($d) {
            if ($d) return $d;
            foreach (STAFF['seed_users'] as $id => $name)
                $d[$id] = ['name' => $name, 'role' => 'staff', 'hash' => null, 'active' => true, 'created' => date('c')];
            $d['admin'] = ['name' => 'Admin', 'role' => 'admin', 'hash' => null, 'active' => true, 'created' => date('c')];
            return $d;
        });
    }
    return $u;
}
function staff_users($activeOnly = true)
{
    return array_filter(users(), fn($u) => $u['role'] === 'staff' && (!$activeOnly || $u['active']));
}
function user_name($id) { $u = users(); return $u[$id]['name'] ?? $id; }
function admin_ready() { $u = users(); return !empty($u['admin']['hash']); }

/* ------------------------------------------------------------------ network lock */

function client_ip()
{
    if (STAFF['trust_proxy_header']) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR'] as $h)
            if (!empty($_SERVER[$h])) return trim(explode(',', $_SERVER[$h])[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '';
}
function settings()
{
    return sd_read('settings.json', []) + ['allowed_ips' => [], 'admin_anywhere' => true];
}
function lock_active() { return (bool)settings()['allowed_ips']; }
function on_restaurant_network()
{
    $ips = settings()['allowed_ips'];
    if (!$ips) return true;                    // lock not set up yet
    $ip = client_ip();
    foreach ($ips as $row) if (ip_match($ip, $row['ip'])) return true;
    return false;
}
/** Exact IP, or a CIDR range like 81.82.0.0/24 (IPv4 and IPv6). */
function ip_match($ip, $rule)
{
    if (strpos($rule, '/') === false) return $ip === $rule;
    [$net, $bits] = explode('/', $rule, 2);
    $a = @inet_pton($ip); $b = @inet_pton($net);
    if ($a === false || $b === false || strlen($a) !== strlen($b)) return false;
    $bits = (int)$bits; $bytes = intdiv($bits, 8); $rem = $bits % 8;
    if (substr($a, 0, $bytes) !== substr($b, 0, $bytes)) return false;
    if ($rem === 0) return true;
    $mask = chr((0xFF << (8 - $rem)) & 0xFF);
    return (($a[$bytes] & $mask) === ($b[$bytes] & $mask));
}
/** May this user use the platform from where they are now? */
function network_ok($role)
{
    if ($role === 'admin' && settings()['admin_anywhere']) return true;
    return on_restaurant_network();
}

/* ------------------------------------------------------------------ session, csrf, login */

function staff_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('nani_staff');
    session_set_cookie_params(['lifetime' => 0, 'path' => BASE . '/staff', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    if (!empty($_SESSION['uid']) && (time() - ($_SESSION['since'] ?? 0)) > STAFF['session_hours'] * 3600) {
        $_SESSION = ['csrf' => bin2hex(random_bytes(16))];
    }
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function csrf_ok() { return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? '')); }

function current_user()
{
    $id = $_SESSION['uid'] ?? null; if (!$id) return null;
    $u = users()[$id] ?? null;
    if (!$u || !$u['active']) { unset($_SESSION['uid']); return null; }
    return ['id' => $id] + $u;
}

function login_blocked($key)
{
    $a = sd_read('attempts.json', []);
    $rec = $a[$key] ?? null;
    return $rec && $rec['n'] >= 5 && (time() - $rec['last']) < 900;
}
function login_failed($key)
{
    sd_update('attempts.json', function ($a) use ($key) {
        foreach ($a as $k => $r) if (time() - $r['last'] > 900) unset($a[$k]);
        $a[$key] = ['n' => ($a[$key]['n'] ?? 0) + 1, 'last' => time()];
        return $a;
    });
}
function login_clear($key) { sd_update('attempts.json', function ($a) use ($key) { unset($a[$key]); return $a; }); }

/** Returns error text, or '' on success. */
function attempt_login($id, $password, $wantRole)
{
    $key = $id . '|' . client_ip();
    if (login_blocked($key)) return 'Te veel foute pogingen. Probeer over 15 minuten opnieuw.';
    $u = users()[$id] ?? null;
    if (!$u || !$u['active'] || $u['role'] !== $wantRole || empty($u['hash']) || !password_verify($password, $u['hash'])) {
        login_failed($key);
        if ($u && $u['active'] && empty($u['hash'])) return 'Er is nog geen wachtwoord voor jou ingesteld. Vraag het aan de zaakvoerder.';
        return 'Naam of wachtwoord klopt niet.';
    }
    if (!network_ok($u['role'])) return 'Je bent niet verbonden met de wifi van NANI.';
    login_clear($key);
    session_regenerate_id(true);
    $_SESSION['uid'] = $id; $_SESSION['since'] = time();
    return '';
}

function set_password($id, $pw)
{
    sd_update('users.json', function ($d) use ($id, $pw) {
        if (isset($d[$id])) { $d[$id]['hash'] = password_hash($pw, PASSWORD_DEFAULT); $d[$id]['pw_changed'] = date('c'); }
        return $d;
    });
}

/* ------------------------------------------------------------------ flash + redirect */

function flash($msg, $type = 'ok') { $_SESSION['flash'][] = [$type, $msg]; }
function flashes()
{
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']);
    $out = '';
    foreach ($f as [$t, $m]) $out .= '<p class="flash flash-' . e($t) . '" role="status">' . e($m) . '</p>';
    return $out;
}
function go($url) { header('Location: ' . $url); exit; }
function self_url($script, $p = '', $extra = [])
{
    $q = array_filter(['p' => $p] + $extra, fn($v) => $v !== '' && $v !== null);
    return BASE . '/staff/' . $script . ($q ? '?' . http_build_query($q) : '');
}

/* ------------------------------------------------------------------ prikklok (append-only) */

/** Append one event. This is the only way anything is written to clock.jsonl. */
function clock_append(array $ev)
{
    sd_ensure_dir();
    $ev = ['id' => sd_id($ev['type'] === 'void' ? 'v' : 'c'), 'logged' => date('c')] + $ev;
    $line = json_encode($ev, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    if (file_put_contents(sd_path('clock.jsonl'), $line, FILE_APPEND | LOCK_EX) === false)
        throw new RuntimeException('Kon niet wegschrijven');
    return $ev;
}

/** All raw events, oldest first. */
function clock_events()
{
    $f = sd_path('clock.jsonl'); if (!is_file($f)) return [];
    $h = fopen($f, 'r'); flock($h, LOCK_SH);
    $out = [];
    while (($line = fgets($h)) !== false) { $v = json_decode($line, true); if (is_array($v)) $out[] = $v; }
    flock($h, LOCK_UN); fclose($h);
    return $out;
}

/** Clock-in/out entries with void info attached, sorted by the time they count for. */
function clock_entries()
{
    $voids = []; $entries = [];
    foreach (clock_events() as $ev) {
        if ($ev['type'] === 'void') $voids[$ev['target']] = $ev;
        else $entries[] = $ev;
    }
    foreach ($entries as &$en) $en['void'] = $voids[$en['id']] ?? null;
    unset($en);
    usort($entries, fn($a, $b) => strcmp($a['at'], $b['at']) ?: strcmp($a['logged'], $b['logged']));
    return $entries;
}

/** Clock entry types. 'pause' starts a break, 'resume' ends it. */
const CLOCK_TYPES = ['in' => 'In', 'pause' => 'Pauze', 'resume' => 'Terug van pauze', 'out' => 'Uit'];
function clock_label($t) { return CLOCK_TYPES[$t] ?? $t; }

/**
 * Pair valid entries into work periods per user. Breaks are subtracted from the worked time.
 * Returns [uid => [ ['in'=>entry,'out'=>entry|null,'secs'=>int,'break_secs'=>int,'breaks'=>[[start,end|null]],'on_break'=>bool,'open'=>bool], ... ]]
 */
function clock_periods($entries = null)
{
    $entries = $entries ?? clock_entries();
    $per = [];
    foreach ($entries as $en) {
        if ($en['void']) continue;
        $u = $en['user'];
        $per[$u] = $per[$u] ?? [];
        $last = count($per[$u]) - 1;
        $open = $last >= 0 && $per[$u][$last]['open'];
        if ($en['type'] === 'in') {
            $per[$u][] = ['in' => $en, 'out' => null, 'secs' => 0, 'break_secs' => 0, 'breaks' => [], 'on_break' => false, 'open' => true];
            continue;
        }
        if (!$open) {
            if ($en['type'] === 'out') $per[$u][] = ['in' => null, 'out' => $en, 'secs' => 0, 'break_secs' => 0, 'breaks' => [], 'on_break' => false, 'open' => false];   // out without in
            continue;
        }
        $p = &$per[$u][$last];
        if ($en['type'] === 'pause' && !$p['on_break']) { $p['breaks'][] = [$en['at'], null]; $p['on_break'] = true; }
        elseif ($en['type'] === 'resume' && $p['on_break']) { $p['breaks'][count($p['breaks']) - 1][1] = $en['at']; $p['on_break'] = false; }
        elseif ($en['type'] === 'out') {
            if ($p['on_break']) { $p['breaks'][count($p['breaks']) - 1][1] = $en['at']; $p['on_break'] = false; }
            $p['out'] = $en; $p['open'] = false;
            $p['break_secs'] = array_sum(array_map(fn($b) => max(0, strtotime($b[1]) - strtotime($b[0])), $p['breaks']));
            $p['secs'] = max(0, strtotime($en['at']) - strtotime($p['in']['at']) - $p['break_secs']);
        }
        unset($p);
    }
    return $per;
}
function clock_status($uid)
{
    $p = clock_periods()[$uid] ?? [];
    $last = end($p);
    return ($last && $last['open']) ? $last : null;
}
/** Seconds worked so far in an open period (breaks excluded). */
function open_worked($p)
{
    $b = 0; foreach ($p['breaks'] as [$s, $e]) $b += max(0, strtotime($e ?? date('c')) - strtotime($s));
    return max(0, time() - strtotime($p['in']['at']) - $b);
}
/**
 * The one place a staff member's own clock action is checked and written (staff page and counter tablet).
 * Returns [ok(bool), message].
 */
function clock_action($uid, $type, $area = '', $note = '', $source = 'self')
{
    $open = clock_status($uid);
    if (!isset(CLOCK_TYPES[$type])) return [false, 'Onbekende actie.'];
    if ($type === 'in' && $open) return [false, 'Je bent al ingeklokt sinds ' . hhmm($open['in']['at']) . '.'];
    if ($type !== 'in' && !$open) return [false, 'Je bent niet ingeklokt.'];
    if ($type === 'pause' && $open['on_break']) return [false, 'Je bent al in pauze.'];
    if ($type === 'resume' && !$open['on_break']) return [false, 'Je bent niet in pauze.'];
    if ($type === 'in') { if (!isset(STAFF['areas'][$area])) $area = array_key_first(STAFF['areas']); }
    else $area = $open['in']['area'] ?? '';
    $now = date('c');
    clock_append(['type' => $type, 'user' => $uid, 'at' => $now, 'area' => $area, 'source' => $source, 'by' => $uid,
        'ip' => client_ip(), 'note' => mb_substr(trim((string)$note), 0, 200)]);
    $msg = ['in' => 'Ingeklokt om ' . hhmm($now) . '. Fijne shift.', 'pause' => 'Pauze gestart om ' . hhmm($now) . '. Smakelijk.',
            'resume' => 'Terug van pauze om ' . hhmm($now) . '.', 'out' => 'Uitgeklokt om ' . hhmm($now) . '. Tot de volgende keer.'][$type];
    return [true, $msg];
}
function stale($period) { return $period['open'] && (time() - strtotime($period['in']['at'])) > STAFF['max_shift_hours'] * 3600; }

/** Hours worked per user and per day in [from, to) (Y-m-d). Periods count on the day they start. */
function hours_between($from, $to)
{
    $out = [];
    foreach (clock_periods() as $uid => $list) foreach ($list as $p) {
        if (!$p['in'] || !$p['out']) continue;
        $day = substr($p['in']['at'], 0, 10);
        if ($day < $from || $day >= $to) continue;
        $out[$uid]['days'][$day] = ($out[$uid]['days'][$day] ?? 0) + $p['secs'];
        $out[$uid]['total'] = ($out[$uid]['total'] ?? 0) + $p['secs'];
    }
    return $out;
}
function hm($secs) { $m = intdiv((int)$secs, 60); return intdiv($m, 60) . 'u' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT); }
function dec_hours($secs) { return number_format($secs / 3600, 2, ',', ''); }

/* ------------------------------------------------------------------ dates (Dutch) */

const NL_DAYS = ['maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag', 'zondag'];
const NL_DAYS_SHORT = ['ma', 'di', 'wo', 'do', 'vr', 'za', 'zo'];
const NL_MONTHS = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
function nl_date($ymd, $withDay = true)
{
    $t = strtotime($ymd);
    return ($withDay ? NL_DAYS[(int)date('N', $t) - 1] . ' ' : '') . (int)date('j', $t) . ' ' . NL_MONTHS[(int)date('n', $t) - 1];
}
function nl_short($ymd) { $t = strtotime($ymd); return NL_DAYS_SHORT[(int)date('N', $t) - 1] . ' ' . date('j/n', $t); }
/** CSV cell that Excel won't run as a formula (text starting with = + - @ gets a leading '). */
function csv_safe($v) { $v = (string)$v; return ($v !== '' && !is_numeric($v) && strpbrk($v[0], "=+-@\t\r") !== false) ? "'" . $v : $v; }
function csv_row($fh, array $row) { return fputcsv($fh, array_map('csv_safe', $row), ';'); }
function hhmm($iso) { return date('H:i', strtotime($iso)); }
function week_start($ymd = null) { $t = strtotime($ymd ?? date('Y-m-d')); return date('Y-m-d', strtotime('-' . ((int)date('N', $t) - 1) . ' days', $t)); }
function valid_date($s) { $d = DateTime::createFromFormat('Y-m-d', (string)$s); return $d && $d->format('Y-m-d') === $s; }
function valid_time($s) { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$s); }

/* ------------------------------------------------------------------ shifts, requests, notes */

function shifts() { $s = sd_read('shifts.json', []); usort($s, fn($a, $b) => strcmp($a['date'] . $a['start'], $b['date'] . $b['start'])); return $s; }
function shift_starts($s) { return strtotime($s['date'] . ' ' . $s['start']); }
function area_name($k) { return STAFF['areas'][$k] ?? $k; }
function requests_all() { $r = sd_read('requests.json', []); usort($r, fn($a, $b) => strcmp($b['created'], $a['created'])); return $r; }
function notes_all() { $n = sd_read('notes.json', []); usort($n, fn($a, $b) => strcmp($b['created'], $a['created'])); return $n; }
/* ------------------------------------------------------------------ teams (FOH / BOH) */
// Every staff member belongs to a team. It decides which checklists, stock items and course lessons they see.
// Default is FOH: at the start only the front of house works with the platform. Set per person in Admin → Personeel.
const TEAMS = ['foh' => 'Zaal (FOH)', 'boh' => 'Keuken (BOH)'];
function user_team($u = null)
{
    $u = $u ?? current_user();
    if (!$u) return 'foh';
    if (($u['role'] ?? '') === 'admin') return 'all';
    return isset(TEAMS[$u['team'] ?? '']) ? $u['team'] : 'foh';
}
/** Does a thing meant for $forTeam ('foh', 'boh' or 'all') show for someone in $team? */
function team_sees($forTeam, $team = null) { $team = $team ?? user_team(); return $team === 'all' || $forTeam === 'all' || $forTeam === $team; }

const REQ_TYPES = ['verlof' => 'Verlof / vrije dag', 'ruil' => 'Shift ruilen', 'beschikbaar' => 'Beschikbaarheid', 'ander' => 'Iets anders'];
const REQ_STATUS = ['open' => 'In behandeling', 'ok' => 'Goedgekeurd', 'nee' => 'Afgewezen'];

/* ------------------------------------------------------------------ layout */

function page_open($title, $role, $tabs = [], $active = '')
{
    $u = current_user();
    $GLOBALS['APP_NAV'] = ['role' => $role, 'tabs' => $u ? $tabs : [], 'active' => $active];
    $css = BASE . '/staff/staff.css?v=' . (is_file(__DIR__ . '/../staff.css') ? filemtime(__DIR__ . '/../staff.css') : 1);
    echo '<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
       . '<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#141210">'
       . '<title>' . e($title) . ' · NANI personeel</title>'
       . '<link rel="icon" href="' . BASE . '/assets/brand/favicon.svg" type="image/svg+xml">'
       . '<link rel="stylesheet" href="' . BASE . '/assets/fonts/fonts.css">'
       . '<link rel="stylesheet" href="' . e($css) . '">' . (function_exists('app_head') ? app_head() : '') . '</head><body class="role-' . e($role) . '">';
    echo '<header class="bar"><div class="wrap bar-in">'
       . '<a class="brand" href="' . e(self_url($role === 'admin' ? 'admin.php' : 'index.php')) . '">' . mon(30, BRAND['brass'], BRAND['black'], '')
       . '<span class="brand-t"><span class="wm">NANI</span><span class="brand-s">' . ($role === 'admin' ? 'ADMIN' : 'PERSONEEL') . '</span></span></a>';
    if ($u) echo '<div class="bar-user"><span>' . e($u['name']) . '</span>'
       . '<form method="post" action="' . e(self_url($role === 'admin' ? 'admin.php' : 'index.php', 'logout')) . '">' . csrf_field() . '<button class="link">Afmelden</button></form></div>';
    echo '</div>';
    if ($tabs && $u) {
        echo '<nav class="tabs" aria-label="Menu"><div class="wrap tabs-in">';
        foreach ($tabs as $k => $label) echo '<a data-tab="' . e($k) . '" href="' . e(self_url($role === 'admin' ? 'admin.php' : 'index.php', $k)) . '"' . ($k === $active ? ' class="on" aria-current="page"' : '') . '>' . e($label) . '</a>';
        echo '</div></nav>';
    }
    echo '</header><main class="wrap main">' . flashes();
}
function page_close()
{
    echo '</main><footer class="wrap foot"><span>NANI · Gentplaats 3 · ' . e(client_ip()) . '</span><span>' . (on_restaurant_network() && lock_active() ? 'Verbonden met NANI-wifi' : (lock_active() ? 'Niet op NANI-wifi' : 'Wifi-slot nog niet ingesteld')) . '</span></footer>'
       . '<script>document.querySelectorAll("form[data-confirm]").forEach(function(f){f.addEventListener("submit",function(e){if(!confirm(f.dataset.confirm))e.preventDefault();});});'
       . 'document.querySelectorAll("[data-tick]").forEach(function(el){var s=+el.dataset.tick;function u(){var d=Math.max(0,Math.floor(Date.now()/1000)-s),h=Math.floor(d/3600),m=Math.floor(d%3600/60);el.textContent=h+"u"+(m<10?"0":"")+m;}u();setInterval(u,20000);});</script>'
       . (function_exists('app_foot') ? app_foot() : '')
       . '</body></html>';
}
function blocked_page($role)
{
    http_response_code(403);
    page_open('Geen toegang', $role);
    echo '<section class="card center">' . mon(64, BRAND['brass'], BRAND['black'], '') . '<h1 class="h">Alleen op de wifi van NANI</h1>'
       . '<p>Het personeelsplatform werkt alleen als je verbonden bent met de wifi in de zaak. Verbind met de NANI-wifi en laad de pagina opnieuw.</p>'
       . '<p class="quiet small">Jouw adres nu: ' . e(client_ip()) . '</p></section>';
    page_close(); exit;
}

/* ------------------------------------------------------------------ counter tablet (toog) */

/** Is this browser a registered counter tablet? (long-lived cookie set by the admin) */
function kiosk_ok()
{
    $tok = (string)($_COOKIE['nani_kiosk'] ?? '');
    if ($tok === '') return false;
    return isset((settings()['kiosk'] ?? [])[hash('sha256', $tok)]);
}
function kiosk_register($label)
{
    $tok = bin2hex(random_bytes(24));
    sd_update('settings.json', function ($s) use ($tok, $label) { $s['kiosk'][hash('sha256', $tok)] = ['label' => $label, 'added' => date('c')]; return $s; });
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('nani_kiosk', $tok, ['expires' => time() + 400 * 86400, 'path' => BASE . '/staff', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
}
function set_pin($id, $pin)
{
    sd_update('users.json', function ($d) use ($id, $pin) {
        if (isset($d[$id])) { $d[$id]['pin'] = $pin === '' ? null : password_hash($pin, PASSWORD_DEFAULT); $d[$id]['pin_changed'] = date('c'); }
        return $d;
    });
}
