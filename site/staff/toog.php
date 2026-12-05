<?php
/**
 * staff/toog.php — counter tablet: one shared tablet, staff tap their name, type their PIN and clock
 * in, start/stop a break or clock out. Works only on a tablet the admin registered (Wifi & instellingen)
 * and only on the restaurant wifi.
 */
require __DIR__ . '/includes/core.php';
staff_session();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (!on_restaurant_network()) blocked_page('staff');

function toog_open($title)
{
    $css = BASE . '/staff/staff.css?v=' . filemtime(__DIR__ . '/staff.css');
    echo '<!DOCTYPE html><html lang="nl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#141210">'
       . '<title>' . e($title) . ' · NANI toog</title><link rel="icon" href="' . BASE . '/assets/brand/favicon.svg" type="image/svg+xml">'
       . '<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Shippori+Mincho+B1:wght@600&display=swap" rel="stylesheet"><link rel="stylesheet" href="' . e($css) . '"></head><body class="toog">'
       . '<header class="toog-bar"><span class="brand">' . mon(34, BRAND['brass'], BRAND['black'], '') . '<span class="brand-t"><span class="wm">NANI</span><span class="brand-s">TOOG</span></span></span><span class="toog-clock" id="clk">' . date('H:i') . '</span></header><main class="toog-main">';
}
function toog_close($back = false)
{
    echo '</main><script>setInterval(function(){var d=new Date();document.getElementById("clk").textContent=(d.getHours()<10?"0":"")+d.getHours()+":"+(d.getMinutes()<10?"0":"")+d.getMinutes();},10000);'
       . ($back ? 'setTimeout(function(){location.href=' . json_encode(self_url('toog.php')) . ';},' . (int)$back . ');' : '') . '</script></body></html>';
    exit;
}

if (!kiosk_ok()) {
    http_response_code(403);
    toog_open('Niet geregistreerd');
    echo '<section class="card center">' . mon(64, BRAND['brass'], BRAND['black'], '') . '<h1 class="h">Dit toestel is geen toog-tablet</h1><p>De zaakvoerder kan deze tablet registreren: meld je hier aan als admin, ga naar <strong>Wifi &amp; instellingen</strong> en kies <strong>Maak van dit toestel de toog-tablet</strong>.</p><p><a class="btn btn-line" href="' . e(self_url('admin.php', 'instellingen')) . '">Naar admin</a></p></section>';
    toog_close();
}

$people = staff_users();
$step = $_POST['step'] ?? '';
$who = (string)($_POST['user'] ?? '');

// Step 2: PIN check → remember for 60 seconds
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'pin' && csrf_ok() && isset($people[$who])) {
    $key = 'pin|' . $who;
    $pin = preg_replace('/\D/', '', (string)($_POST['pin'] ?? ''));
    $u = $people[$who];
    if (login_blocked($key)) $err = 'Te veel foute pincodes. Wacht 15 minuten of klok in via je gsm.';
    elseif (empty($u['pin'])) $err = 'Je hebt nog geen pincode. Vraag ze aan de zaakvoerder.';
    elseif (!password_verify($pin, $u['pin'])) { login_failed($key); $err = 'Pincode klopt niet.'; }
    else { login_clear($key); $_SESSION['toog'] = ['user' => $who, 'until' => time() + 60]; $err = ''; }
    if ($err !== '') { $_SESSION['toog_err'] = [$who, $err]; go(self_url('toog.php', '', ['u' => $who])); }
    go(self_url('toog.php', '', ['u' => $who, 'ok' => 1]));
}
// Step 3: the action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 'act' && csrf_ok()) {
    $t = $_SESSION['toog'] ?? null; unset($_SESSION['toog']);
    if (!$t || $t['until'] < time()) { $_SESSION['toog_err'] = ['', 'Te lang gewacht. Kies je naam opnieuw.']; go(self_url('toog.php')); }
    [$ok, $msg] = clock_action($t['user'], (string)($_POST['type'] ?? ''), (string)($_POST['area'] ?? ''), '', 'toog');
    $_SESSION['toog_done'] = [$t['user'], $ok, $msg];
    go(self_url('toog.php', '', ['done' => 1]));
}

// Screens
if (!empty($_GET['done']) && !empty($_SESSION['toog_done'])) {
    [$uid, $ok, $msg] = $_SESSION['toog_done']; unset($_SESSION['toog_done']);
    toog_open('Bevestigd');
    echo '<section class="toog-done ' . ($ok ? 'ok' : 'warn') . '"><p class="toog-name">' . e(user_name($uid)) . '</p><p class="toog-msg">' . e($msg) . '</p></section>';
    toog_close(3500);
}

$u = (string)($_GET['u'] ?? '');
if ($u !== '' && isset($people[$u])) {
    $err = ($_SESSION['toog_err'][0] ?? null) === $u ? $_SESSION['toog_err'][1] : ''; unset($_SESSION['toog_err']);
    $t = $_SESSION['toog'] ?? null;
    toog_open($people[$u]['name']);
    if (!empty($_GET['ok']) && $t && $t['user'] === $u && $t['until'] >= time()) {
        $open = clock_status($u);
        echo '<h1 class="h toog-h">' . e($people[$u]['name']) . '</h1>';
        echo '<p class="quiet toog-status">' . ($open ? ($open['on_break'] ? 'In pauze sinds ' . e(hhmm(end($open['breaks'])[0])) : 'Ingeklokt sinds ' . e(hhmm($open['in']['at'])) . ' · ' . e(area_name($open['in']['area'] ?? '')) . ' · gewerkt ' . e(hm(open_worked($open)))) : 'Niet ingeklokt') . '</p>';
        echo '<form method="post" class="toog-actions" action="' . e(self_url('toog.php')) . '">' . csrf_field() . '<input type="hidden" name="step" value="act">';
        if (!$open) {
            echo '<p class="lbl">Waar werk je?</p><div class="chips toog-chips">'; $first = true;
            foreach (STAFF['areas'] as $k => $n) { echo '<label class="chip"><input type="radio" name="area" value="' . e($k) . '"' . ($first ? ' checked' : '') . '><span>' . e($n) . '</span></label>'; $first = false; }
            echo '</div><button class="btn btn-brass toog-big" name="type" value="in">Inklokken</button>';
        } elseif ($open['on_break']) {
            echo '<button class="btn btn-brass toog-big" name="type" value="resume">Pauze stoppen</button><button class="btn btn-line toog-big" name="type" value="out">Uitklokken</button>';
        } else {
            echo '<button class="btn btn-line toog-big" name="type" value="pause">Pauze starten</button><button class="btn btn-brass toog-big" name="type" value="out">Uitklokken</button>';
        }
        echo '</form><p><a class="btn-text" href="' . e(self_url('toog.php')) . '">← Annuleer</a></p>';
        toog_close(60000);
    }
    // PIN pad
    echo '<h1 class="h toog-h">' . e($people[$u]['name']) . '</h1>' . ($err ? '<p class="flash flash-err" role="alert">' . e($err) . '</p>' : '<p class="quiet">Tik je pincode.</p>')
       . '<form method="post" class="pinform" action="' . e(self_url('toog.php')) . '" autocomplete="off">' . csrf_field() . '<input type="hidden" name="step" value="pin"><input type="hidden" name="user" value="' . e($u) . '">'
       . '<input class="in pin-in" id="pin" name="pin" type="password" inputmode="numeric" maxlength="6" pattern="[0-9]*" aria-label="Pincode" readonly>'
       . '<div class="pinpad">';
    foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n) echo '<button type="button" class="pk" data-k="' . $n . '">' . $n . '</button>';
    echo '<button type="button" class="pk pk-sm" data-k="c" aria-label="Wis">Wis</button><button type="button" class="pk" data-k="0">0</button><button class="pk pk-ok" aria-label="Bevestig">OK</button></div></form>'
       . '<p><a class="btn-text" href="' . e(self_url('toog.php')) . '">← Andere naam</a></p>'
       . '<script>(function(){var i=document.getElementById("pin");document.querySelectorAll(".pk[data-k]").forEach(function(b){b.addEventListener("click",function(){var k=b.dataset.k;if(k==="c")i.value="";else if(i.value.length<6)i.value+=k;});});})();</script>';
    toog_close(45000);
}

// Step 1: choose name
$err = ($_SESSION['toog_err'][0] ?? null) === '' ? $_SESSION['toog_err'][1] : ''; unset($_SESSION['toog_err']);
$per = clock_periods();
toog_open('Wie ben je?');
echo '<h1 class="h toog-h">Wie ben je?</h1>' . ($err ? '<p class="flash flash-warn">' . e($err) . '</p>' : '') . '<div class="toog-names">';
foreach ($people as $id => $p) {
    $list = $per[$id] ?? []; $last = end($list);
    $st = ($last && $last['open']) ? ($last['on_break'] ? 'pauze' : 'in') : 'uit';
    echo '<a class="toog-name-btn st-' . $st . '" href="' . e(self_url('toog.php', '', ['u' => $id])) . '"><span>' . e($p['name']) . '</span><small>' . ['in' => 'Ingeklokt', 'pauze' => 'In pauze', 'uit' => 'Niet ingeklokt'][$st] . '</small></a>';
}
echo '</div>';
toog_close();
