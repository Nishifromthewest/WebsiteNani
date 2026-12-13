<?php
/**
 * mod-haccp.php — voedselveiligheid: checklists (openen/sluiten), temperaturen, ontvangst van goederen.
 * Append-only in staff/data/haccp.jsonl (like the clock): staff only add, the admin can strike an
 * entry with a reason. The default lists are a starting point: adjust them in Admin → HACCP.
 */

const HACCP_DEFAULTS = [
    'lists' => [
        'openen' => ['name' => 'Keuken openen', 'team' => 'boh', 'items' => [
            'Handen gewassen, schone werkkledij, haar bedekt',
            'Werkbanken, snijplanken en messen gereinigd en ontsmet',
            'Vis gecontroleerd op geur, kleur en stevigheid',
            'Datumetiketten gecontroleerd (THT, datum van openen); vervallen producten weg',
            'Sushirijst vers gemaakt, tijd op het etiket',
            'Zeep, papier en ontsmetting aan elke wasbak',
        ]],
        'sluiten' => ['name' => 'Keuken sluiten', 'team' => 'boh', 'items' => [
            'Restanten afgedekt, gelabeld met datum en gekoeld, of weggegooid',
            'Sushirijst van vandaag weggegooid',
            'Werkbanken, snijplanken, messen en sushitoog gereinigd en ontsmet',
            'Keukenvloer gereinigd',
            'Afval en glas buiten gezet, vuilbakken gereinigd',
            'Koelingen gesloten, temperaturen gemeten',
        ]],
        // Front of house: from Werkinstructies keuken en zaal (ontwerp 5/12/2026), section 1 and 3.
        'zaal_openen' => ['name' => 'Zaal openen', 'team' => 'foh', 'items' => [
            'Reservaties nagekeken',
            'Tafels gedekt; kaarsen en tafellampjes aan',
            'Menukaarten nagekeken (juiste versie), sojaflesjes bijgevuld en afgeveegd',
            'Emmertje met 2 schone doekjes klaargezet',
            'Toestellen opgeladen op de toog: kassa, Bancontact, iPad, Uber Eats, Deliveroo',
            'Muziek aan via Spotify (Back en Dining Room)',
            'Winter: verwarming aan. Mooi weer: terras open, parasols open',
            'Frigo\'s aan de toog bijgevuld (drank)',
        ]],
        'zaal_sluiten' => ['name' => 'Zaal en toog sluiten', 'team' => 'foh', 'items' => [
            'Glazen afgewassen, afgedroogd en op het rek',
            'Koffiemachine gereinigd en uit',
            'Toog gereinigd',
            'Leeggoed naar de kelder, op het rek; drank bijgevuld',
            'Wat bijna op of op is aangeduid in Voorraad',
            'Tafellampjes en alle toestellen aan de lader; Deliveroo- en Uber Eats-app gesloten',
            'Muziek uit; winter: verwarming uit',
            'Mooi weer: terrastafels vast, parasols dicht en vast',
            'Tafels gedekt voor morgen',
        ]],
        'kassa' => ['name' => 'Kassa afsluiten', 'team' => 'foh', 'items' => [
            'Kassa: Dag X genomen (tafel → ESC → Functietoetsen → Rapporten → Dag X)',
            'Cash geteld, in de envelop met datum en bedrag',
            'Dag Z afgedrukt',
            'Bancontact-dagrapport genomen',
            'Rapporten bij de envelop; afwijking genoteerd voor Nish',
        ]],
    ],
    // Limits are common guidelines (chilled ≤ 4 °C, fish 0–2 °C, frozen ≤ −18 °C). Check them with your own HACCP plan.
    'points' => [
        ['name' => 'Koelcel', 'min' => 0, 'max' => 4, 'team' => 'boh'],
        ['name' => 'Frigo sushitoog', 'min' => 0, 'max' => 4, 'team' => 'boh'],
        ['name' => 'Visfrigo', 'min' => 0, 'max' => 2, 'team' => 'boh'],
        ['name' => 'Diepvries', 'min' => -30, 'max' => -18, 'team' => 'boh'],
    ],
];

function haccp_cfg()
{
    $c = sd_read('haccp-settings.json', []) ?: HACCP_DEFAULTS;
    // Lists added in a later version show up even when the admin already saved their own lists.
    foreach (HACCP_DEFAULTS['lists'] as $k => $l) if (!isset($c['lists'][$k]) && !in_array($k, $c['removed'] ?? [], true)) $c['lists'][$k] = $l;
    foreach ($c['lists'] as $k => &$l) { $l['team'] = $l['team'] ?? (HACCP_DEFAULTS['lists'][$k]['team'] ?? 'boh'); if ($k === 'openen' && $l['name'] === 'Openen') $l['name'] = 'Keuken openen'; if ($k === 'sluiten' && $l['name'] === 'Sluiten') $l['name'] = 'Keuken sluiten'; }
    unset($l);
    foreach ($c['points'] as &$pt) $pt['team'] = $pt['team'] ?? 'boh'; unset($pt);
    return $c;
}

function haccp_append(array $r) { sd_ensure_dir(); $r = ['id' => sd_id('h'), 'at' => date('c'), 'by' => current_user()['id'] ?? '?', 'ip' => client_ip()] + $r;
    file_put_contents(sd_path('haccp.jsonl'), json_encode($r, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX); return $r; }
function haccp_rows()
{
    $f = sd_path('haccp.jsonl'); if (!is_file($f)) return [];
    $rows = []; $voids = [];
    foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) { $r = json_decode($l, true); if (!$r) continue; if ($r['kind'] === 'void') $voids[$r['target']] = $r; else $rows[] = $r; }
    foreach ($rows as &$r) $r['void'] = $voids[$r['id']] ?? null; unset($r);
    return $rows;
}
function haccp_day($day) { return array_values(array_filter(haccp_rows(), fn($r) => substr($r['at'], 0, 10) === $day && !$r['void'])); }
function temp_ok($v, $pt) { return $v >= $pt['min'] && $v <= $pt['max']; }
function temp_range($pt) { return $pt['min'] <= -20 ? '≤ ' . $pt['max'] . ' °C' : $pt['min'] . ' tot ' . $pt['max'] . ' °C'; }

function haccp_handle($act, $isAdmin)
{
    $cfg = haccp_cfg();
    if ($act === 'haccp_list') {
        $key = (string)($_POST['list'] ?? ''); if (!isset($cfg['lists'][$key])) return false;
        $done = (array)($_POST['done'] ?? []); $items = [];
        foreach ($cfg['lists'][$key]['items'] as $i => $txt) $items[] = ['text' => $txt, 'ok' => in_array((string)$i, $done, true)];
        $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 400);
        $missing = count(array_filter($items, fn($x) => !$x['ok']));
        if ($missing && $note === '') { flash('Niet alles aangevinkt: schrijf in de opmerking waarom.', 'err'); return true; }
        haccp_append(['kind' => 'checklist', 'list' => $key, 'name' => $cfg['lists'][$key]['name'], 'items' => $items, 'note' => $note]);
        flash('Checklist “' . $cfg['lists'][$key]['name'] . '” bewaard' . ($missing ? " ($missing punt(en) niet in orde, opmerking bewaard)." : '.'), $missing ? 'warn' : 'ok');
        return true;
    }
    if ($act === 'haccp_temp') {
        $saved = 0; $bad = [];
        foreach ($cfg['points'] as $i => $pt) {
            $raw = str_replace(',', '.', trim((string)($_POST['t'][$i] ?? '')));
            if ($raw === '') continue;
            if (!is_numeric($raw)) { flash('Temperatuur voor ' . $pt['name'] . ' is geen getal.', 'err'); return true; }
            $v = round((float)$raw, 1); $ok = temp_ok($v, $pt);
            $action = mb_substr(trim((string)($_POST['a'][$i] ?? '')), 0, 300);
            if (!$ok && $action === '') { flash($pt['name'] . ': ' . $v . ' °C ligt buiten ' . temp_range($pt) . '. Schrijf op wat je gedaan hebt (bv. producten verplaatst, technieker gebeld).', 'err'); return true; }
            haccp_append(['kind' => 'temp', 'point' => $pt['name'], 'value' => $v, 'min' => $pt['min'], 'max' => $pt['max'], 'ok' => $ok, 'action' => $action]);
            $saved++; if (!$ok) $bad[] = $pt['name'];
        }
        flash($saved ? "$saved temperatuur/temperaturen bewaard." . ($bad ? ' Buiten de norm: ' . implode(', ', $bad) . '. De zaakvoerder ziet dit.' : '') : 'Vul minstens één temperatuur in.', $bad ? 'warn' : ($saved ? 'ok' : 'err'));
        return true;
    }
    if ($act === 'haccp_goods') {
        $sup = mb_substr(trim((string)($_POST['supplier'] ?? '')), 0, 80); $prod = mb_substr(trim((string)($_POST['product'] ?? '')), 0, 120);
        $raw = str_replace(',', '.', trim((string)($_POST['temp'] ?? ''))); $ok = ($_POST['ok'] ?? '') === '1';
        $note = mb_substr(trim((string)($_POST['note'] ?? '')), 0, 300);
        if ($sup === '' || $prod === '') { flash('Vul leverancier en product in.', 'err'); return true; }
        if ($raw !== '' && !is_numeric($raw)) { flash('Temperatuur is geen getal.', 'err'); return true; }
        if (!$ok && $note === '') { flash('Geweigerd of niet in orde: schrijf erbij wat er mis was.', 'err'); return true; }
        haccp_append(['kind' => 'goods', 'supplier' => $sup, 'product' => $prod, 'temp' => $raw === '' ? null : round((float)$raw, 1), 'ok' => $ok, 'note' => $note]);
        flash('Ontvangst bewaard: ' . $prod . ' van ' . $sup . '.', $ok ? 'ok' : 'warn');
        return true;
    }
    if (!$isAdmin) return false;
    if ($act === 'haccp_void') {
        $id = (string)($_POST['row'] ?? ''); $reason = mb_substr(trim((string)($_POST['reason'] ?? '')), 0, 200);
        if ($reason === '') { flash('Geef een reden op.', 'err'); return true; }
        haccp_append(['kind' => 'void', 'target' => $id, 'reason' => $reason]); flash('Registratie doorgestreept. Ze blijft zichtbaar met jouw reden.'); return true;
    }
    if ($act === 'haccp_settings') {
        $new = ['lists' => [], 'points' => [], 'removed' => []];
        foreach ($cfg['lists'] as $k => $l) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($_POST['list_' . $k] ?? '')))));
            if (!$lines) { $new['removed'][] = $k; continue; }   // empty list = removed
            $new['lists'][$k] = ['name' => $l['name'], 'team' => $l['team'], 'items' => array_map(fn($x) => mb_substr($x, 0, 160), array_slice($lines, 0, 30))];
        }
        foreach ((array)($_POST['pt_name'] ?? []) as $i => $name) {
            $name = trim((string)$name); if ($name === '') continue;
            $min = str_replace(',', '.', (string)($_POST['pt_min'][$i] ?? '')); $max = str_replace(',', '.', (string)($_POST['pt_max'][$i] ?? ''));
            if (!is_numeric($min) || !is_numeric($max) || $min > $max) { flash('Controleer min en max voor ' . $name . '.', 'err'); return true; }
            $new['points'][] = ['name' => mb_substr($name, 0, 40), 'min' => (float)$min, 'max' => (float)$max, 'team' => 'boh'];
        }
        sd_update('haccp-settings.json', fn() => $new); flash('HACCP-lijsten bewaard.'); return true;
    }
    return false;
}

function haccp_staff_page()
{
    $cfg = haccp_cfg(); $today = date('Y-m-d'); $rows = haccp_day($today); $url = self_url('index.php', 'haccp');
    $cfg['lists'] = array_filter($cfg['lists'], fn($l) => team_sees($l['team']));
    $cfg['points'] = array_filter($cfg['points'], fn($pt) => team_sees($pt['team']));
    echo '<h1 class="h">Checklists vandaag</h1><p class="quiet">Elke registratie wordt bewaard met je naam en het uur, en kan niet gewist worden. Iets fout ingegeven? Laat het de zaakvoerder weten.</p>';
    foreach ($cfg['lists'] as $key => $list) {
        $done = array_values(array_filter($rows, fn($r) => $r['kind'] === 'checklist' && $r['list'] === $key));
        echo '<section class="card"><h2 class="h2">' . e($list['name']) . '</h2>';
        if ($done) { $d = end($done); echo '<p class="flash flash-ok">Gedaan door ' . e(user_name($d['by'])) . ' om ' . e(hhmm($d['at'])) . ($d['note'] ? ' · “' . e($d['note']) . '”' : '') . '</p><details><summary class="btn-text">Opnieuw invullen</summary>'; }
        echo '<form method="post" class="form" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="haccp_list"><input type="hidden" name="list" value="' . e($key) . '"><ul class="checks">';
        foreach ($list['items'] as $i => $txt) echo '<li><label class="check"><input type="checkbox" name="done[]" value="' . $i . '"><span>' . e($txt) . '</span></label></li>';
        echo '</ul><label class="lbl" for="hn_' . e($key) . '">Opmerking (verplicht als iets niet in orde is)</label><input class="in" id="hn_' . e($key) . '" name="note" maxlength="400"><button class="btn btn-brass">Bewaar checklist</button></form>' . ($done ? '</details>' : '') . '</section>';
    }
    if ($cfg['points']) {
    echo '<section class="card"><h2 class="h2">Temperaturen</h2><form method="post" class="form" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="haccp_temp"><div class="temps">';
    foreach ($cfg['points'] as $i => $pt) {
        $last = array_values(array_filter($rows, fn($r) => $r['kind'] === 'temp' && $r['point'] === $pt['name'])); $l = end($last);
        echo '<div class="temp"><label class="lbl" for="t_' . $i . '">' . e($pt['name']) . ' <span class="quiet">(' . e(temp_range($pt)) . ')</span></label>'
           . '<div class="temp-in"><input class="in" id="t_' . $i . '" name="t[' . $i . ']" inputmode="decimal" placeholder="°C" data-min="' . e($pt['min']) . '" data-max="' . e($pt['max']) . '"><span>°C</span></div>'
           . '<input class="in act-in" name="a[' . $i . ']" placeholder="Buiten de norm? Wat heb je gedaan?" maxlength="300" hidden>'
           . ($l ? '<p class="small ' . ($l['ok'] ? 'quiet' : 'bad') . '">Laatst: ' . e($l['value']) . ' °C om ' . e(hhmm($l['at'])) . ' (' . e(user_name($l['by'])) . ')</p>' : '<p class="small quiet">Vandaag nog niet gemeten.</p>') . '</div>';
    }
    echo '</div><button class="btn btn-brass">Bewaar temperaturen</button></form></section>';
    }
    echo '<script>document.querySelectorAll(".temp input[data-min]").forEach(function(i){i.addEventListener("input",function(){var v=parseFloat(i.value.replace(",",".")),a=i.closest(".temp").querySelector(".act-in"),bad=!isNaN(v)&&(v<+i.dataset.min||v>+i.dataset.max);a.hidden=!bad;a.required=bad;i.classList.toggle("in-bad",bad);});});</script>';
    echo '<section class="card"><h2 class="h2">Ontvangst van goederen</h2><form method="post" class="form grid-form" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="haccp_goods">'
       . '<label><span class="lbl">Leverancier</span><input class="in" name="supplier" required maxlength="80"></label>'
       . '<label><span class="lbl">Product</span><input class="in" name="product" required maxlength="120" placeholder="bv. zalm 10 kg"></label>'
       . '<label><span class="lbl">Temperatuur bij ontvangst</span><input class="in" name="temp" inputmode="decimal" placeholder="°C"></label>'
       . '<fieldset class="span2"><legend class="lbl">In orde?</legend><div class="chips"><label class="chip"><input type="radio" name="ok" value="1" checked><span>Aanvaard</span></label><label class="chip"><input type="radio" name="ok" value="0"><span>Niet in orde / geweigerd</span></label></div></fieldset>'
       . '<label class="span2"><span class="lbl">Opmerking</span><input class="in" name="note" maxlength="300"></label><button class="btn btn-brass">Bewaar</button></form>';
    $goods = array_filter($rows, fn($r) => $r['kind'] === 'goods');
    if ($goods) { echo '<ul class="log">'; foreach ($goods as $g) echo '<li><span class="t">' . e(hhmm($g['at'])) . '</span><span>' . e($g['product'] . ' · ' . $g['supplier'] . ($g['temp'] !== null ? ' · ' . $g['temp'] . ' °C' : '')) . ' · ' . e(user_name($g['by'])) . '</span>' . ($g['ok'] ? '' : '<span class="tag">niet in orde</span>') . '</li>'; echo '</ul>'; }
    echo '</section>';
}

function haccp_admin_page()
{
    $cfg = haccp_cfg(); $all = haccp_rows();
    $from = $_GET['from'] ?? date('Y-m-d', strtotime('-13 days')); $to = $_GET['to'] ?? date('Y-m-d');
    if (!valid_date($from)) $from = date('Y-m-d', strtotime('-13 days')); if (!valid_date($to)) $to = date('Y-m-d');
    if (($_GET['export'] ?? '') === '1') {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="nani-haccp-' . $from . '-tot-' . $to . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        csv_row($o, ['Datum', 'Uur', 'Wie', 'Soort', 'Wat', 'Waarde', 'In orde', 'Opmerking / actie', 'Doorgestreept']);
        foreach ($all as $r) { $d = substr($r['at'], 0, 10); if ($d < $from || $d > $to) continue;
            $what = $r['kind'] === 'checklist' ? $r['name'] : ($r['kind'] === 'temp' ? $r['point'] : $r['product'] . ' (' . $r['supplier'] . ')');
            $val = $r['kind'] === 'temp' ? $r['value'] . ' °C' : ($r['kind'] === 'goods' ? ($r['temp'] !== null ? $r['temp'] . ' °C' : '') : count(array_filter($r['items'], fn($x) => $x['ok'])) . '/' . count($r['items']));
            $ok = $r['kind'] === 'checklist' ? (count(array_filter($r['items'], fn($x) => !$x['ok'])) ? 'nee' : 'ja') : ($r['ok'] ? 'ja' : 'nee');
            csv_row($o, [$d, hhmm($r['at']), user_name($r['by']), ['checklist' => 'Checklist', 'temp' => 'Temperatuur', 'goods' => 'Ontvangst'][$r['kind']], $what, $val, $ok, $r['note'] ?? $r['action'] ?? '', $r['void'] ? $r['void']['reason'] : '']); }
        fclose($o); exit;
    }
    echo '<h1 class="h">HACCP</h1><form method="get" class="filters" action="' . e(self_url('admin.php')) . '"><input type="hidden" name="p" value="haccp"><label><span class="lbl">Van</span><input class="in" type="date" name="from" value="' . e($from) . '"></label><label><span class="lbl">Tot en met</span><input class="in" type="date" name="to" value="' . e($to) . '"></label><button class="btn btn-line btn-sm">Toon</button><a class="btn btn-brass btn-sm" href="' . e(self_url('admin.php', 'haccp', ['from' => $from, 'to' => $to, 'export' => 1])) . '">Download CSV voor de FAVV</a></form>';
    // per day overview (open days only)
    echo '<section class="card scroll"><h2 class="h2">Per dag</h2><table class="tbl"><thead><tr><th>Dag</th>';
    foreach ($cfg['lists'] as $l) echo '<th>' . e($l['name']) . '</th>';
    echo '<th>Temperaturen</th><th>Buiten norm</th></tr></thead><tbody>';
    for ($d = $to; $d >= $from; $d = date('Y-m-d', strtotime($d . ' -1 day'))) {
        $open = !empty(HOURS[strtolower(date('l', strtotime($d)))]);
        $rows = array_filter($all, fn($r) => substr($r['at'], 0, 10) === $d && !$r['void']);
        echo '<tr><td>' . e(nl_short($d)) . (!$open ? ' <span class="small quiet">gesloten</span>' : '') . '</td>';
        foreach ($cfg['lists'] as $k => $l) { $c = array_values(array_filter($rows, fn($r) => $r['kind'] === 'checklist' && $r['list'] === $k)); $x = end($c);
            echo '<td>' . ($x ? '<span class="status ' . (count(array_filter($x['items'], fn($i) => !$i['ok'])) ? 'st-open' : 'st-ok') . '">' . e(hhmm($x['at'])) . ' ' . e(user_name($x['by'])) . '</span>' : ($open ? '<span class="status st-nee">Ontbreekt</span>' : '–')) . '</td>'; }
        $temps = array_filter($rows, fn($r) => $r['kind'] === 'temp'); $bad = array_filter($temps, fn($r) => !$r['ok']);
        echo '<td class="num">' . count($temps) . ' / ' . count($cfg['points']) . '</td><td>' . ($bad ? '<span class="status st-nee">' . count($bad) . '</span>' : '–') . '</td></tr>';
    }
    echo '</tbody></table></section>';
    // problems + full log
    $list = array_reverse(array_filter($all, fn($r) => substr($r['at'], 0, 10) >= $from && substr($r['at'], 0, 10) <= $to));
    echo '<section class="card scroll"><h2 class="h2">Alle registraties</h2><table class="tbl"><thead><tr><th>Wanneer</th><th>Wie</th><th>Wat</th><th>Resultaat</th><th></th></tr></thead><tbody>';
    if (!$list) echo '<tr><td colspan="5" class="quiet">Niets in deze periode.</td></tr>';
    foreach ($list as $r) {
        if ($r['kind'] === 'checklist') { $nok = array_filter($r['items'], fn($x) => !$x['ok']); $what = 'Checklist ' . strtolower($r['name']); $res = ($nok ? 'Niet in orde: ' . implode('; ', array_column($nok, 'text')) : 'Alles in orde') . ($r['note'] ? ' · “' . $r['note'] . '”' : ''); $bad = (bool)$nok; }
        elseif ($r['kind'] === 'temp') { $what = $r['point']; $res = $r['value'] . ' °C' . ($r['ok'] ? '' : ' · buiten norm · actie: ' . $r['action']); $bad = !$r['ok']; }
        else { $what = 'Ontvangst ' . $r['product'] . ' (' . $r['supplier'] . ')'; $res = ($r['temp'] !== null ? $r['temp'] . ' °C · ' : '') . ($r['ok'] ? 'aanvaard' : 'niet in orde') . ($r['note'] ? ' · ' . $r['note'] : ''); $bad = !$r['ok']; }
        echo '<tr class="' . ($r['void'] ? 'void' : '') . '"><td>' . e(nl_short($r['at']) . ' ' . hhmm($r['at'])) . '</td><td>' . e(user_name($r['by'])) . '</td><td>' . e($what) . '</td><td>' . ($bad ? '<span class="bad">' . e($res) . '</span>' : e($res)) . '</td><td>';
        if ($r['void']) echo '<span class="tag">doorgestreept: ' . e($r['void']['reason']) . '</span>';
        else echo '<details class="void-form"><summary class="btn btn-sm btn-line">Doorstrepen</summary><form method="post" action="' . e(self_url('admin.php', 'haccp', ['from' => $from, 'to' => $to])) . '">' . csrf_field() . '<input type="hidden" name="act" value="haccp_void"><input type="hidden" name="row" value="' . e($r['id']) . '"><input class="in" name="reason" required placeholder="Reden" aria-label="Reden"><button class="btn btn-sm btn-danger">Bevestig</button></form></details>';
        echo '</td></tr>';
    }
    echo '</tbody></table></section>';
    // settings
    echo '<section class="card"><h2 class="h2">Lijsten en normen aanpassen</h2><p class="small quiet">Startversie op basis van gangbare richtlijnen. Leg ze naast jullie eigen HACCP-plan (autocontrolegids horeca) en pas aan. Eén punt per lijn. Een lijst helemaal leegmaken = lijst verwijderen.</p><form method="post" class="form" action="' . e(self_url('admin.php', 'haccp')) . '">' . csrf_field() . '<input type="hidden" name="act" value="haccp_settings"><div class="row2">';
    foreach ($cfg['lists'] as $k => $l) echo '<div><label class="lbl" for="l_' . e($k) . '">' . e($l['name']) . ' <span class="quiet">· ' . e(TEAMS[$l['team']] ?? $l['team']) . '</span></label><textarea class="in" id="l_' . e($k) . '" name="list_' . e($k) . '" rows="8">' . e(implode("\n", $l['items'] ?? [])) . '</textarea></div>';
    echo '</div><p class="lbl">Meetpunten (naam, min °C, max °C). Laat een naam leeg om het punt te verwijderen.</p>';
    $pts = $cfg['points']; $pts[] = ['name' => '', 'min' => 0, 'max' => 4];
    foreach ($pts as $i => $pt) echo '<div class="grid-form pts"><label><span class="lbl">Naam</span><input class="in" name="pt_name[]" value="' . e($pt['name']) . '"></label><label><span class="lbl">Min</span><input class="in" name="pt_min[]" value="' . e($pt['min']) . '" inputmode="decimal"></label><label><span class="lbl">Max</span><input class="in" name="pt_max[]" value="' . e($pt['max']) . '" inputmode="decimal"></label></div>';
    echo '<button class="btn btn-brass">Bewaar</button></form></section>';
}
