<?php
/**
 * mod-stock.php — voorraad: staff mark products as "bijna op" or "op"; the admin sees one order list
 * per supplier with a ready-to-send WhatsApp message. Stored in staff/data/stock.json.
 */

const STOCK_SEED = [
    ['Zalm', 'kg'], ['Tonijn', 'kg'], ['Scampi', 'kg'], ['Masago', 'doos'], ['Kanikama', 'pak'], ['Paling', 'pak'],
    ['Sushirijst', 'zak'], ['Nori', 'pak'], ['Sushi-azijn', 'fles'], ['Sojasaus', 'fles'], ['Wasabi', 'tube'], ['Gember', 'pot'],
    ['Avocado', 'stuk'], ['Komkommer', 'stuk'], ['Panko', 'zak'], ['Tempurabloem', 'zak'], ['Japanse mayonaise', 'fles'], ['Sesamzaad', 'zak'],
    ['Sake', 'fles'], ['Asahi', 'bak'], ['Kirin', 'bak'], ['Matcha', 'pak'],
];

/**
 * Master stock list shared with Noren OS / TableFlow (one list for both systems):
 * staff/includes/stock-master.json = copy of NANI_Project_Upload/06_Operations_TableFlow_import/nani-stock.json,
 * [{id, name, unit, supplier, min, group?}]. Ids are shared, so both systems count the same products.
 */
const STOCK_MASTER = __DIR__ . '/stock-master.json';
function stock_master()
{
    $m = is_file(STOCK_MASTER) ? json_decode((string)file_get_contents(STOCK_MASTER), true) : null;
    if (isset($m['items'])) $m = $m['items'];
    return is_array($m) ? array_values(array_filter($m, fn($x) => !empty($x['id']) && !empty($x['name']))) : [];
}

function stock_data()
{
    $d = sd_read('stock.json', []);
    if (!$d) {
        $d = ['suppliers' => [], 'items' => []];
        if (stock_master()) $d = stock_merge_master($d)[0];
        else foreach (STOCK_SEED as [$n, $u]) $d['items'][] = ['id' => sd_id('p'), 'name' => $n, 'unit' => $u, 'supplier' => '', 'status' => 'ok'];
        sd_update('stock.json', fn($x) => $x ?: $d);
    }
    return $d;
}

/** Merge the master list into the stock data: match on id (or same name), add new, update name/unit/supplier/min/group.
 *  The "bijna op / op" status and notes are never touched. Products not in the master stay. Returns [$d, added, updated]. */
function stock_merge_master(array $d)
{
    $added = 0; $updated = 0;
    $byId = []; $byName = [];
    foreach ($d['items'] as $k => $it) { $byId[$it['id']] = $k; $byName[mb_strtolower(trim($it['name']))] = $k; }
    $have = array_column($d['suppliers'], 'name');
    foreach (stock_master() as $m) {
        $row = ['id' => (string)$m['id'], 'name' => (string)$m['name'], 'unit' => (string)($m['unit'] ?? ''), 'supplier' => (string)($m['supplier'] ?? ''),
                'min' => (string)($m['min'] ?? ''), 'group' => (string)($m['group'] ?? '')];
        if (!empty($m['team'])) $row['team'] = (string)$m['team'];
        if ($row['supplier'] === 'Leverancier invullen') $row['supplier'] = '';
        if (isset($m['last_price'])) { $row['last_price'] = (float)$m['last_price']; $row['last_date'] = (string)($m['last_date'] ?? ''); }
        $k = $byId[$row['id']] ?? $byName[mb_strtolower(trim($row['name']))] ?? null;
        if ($k === null) { $d['items'][] = $row + ['status' => 'ok']; $added++; }
        else { $before = $d['items'][$k]; $d['items'][$k] = array_merge($before, $row); if ($d['items'][$k] != $before) $updated++; }
        if ($row['supplier'] !== '' && !in_array($row['supplier'], $have, true)) { $d['suppliers'][] = ['name' => $row['supplier'], 'phone' => '']; $have[] = $row['supplier']; }
    }
    return [$d, $added, $updated];
}
/* Teams: front of house counts drinks and FOH supplies, the kitchen (BOH) the rest. Set per product with 'team'
   in the master list; otherwise by group. */
const STOCK_GROUP_TEAM = ['Drank' => 'foh', 'Verpakking' => 'foh', 'Onderhoud' => 'all'];
const STOCK_ITEM_TEAM = ['Bamboespiesen (yakitori)' => 'boh', 'Baran (sushigras)' => 'boh', 'Keukenrol' => 'boh', 'Vershoudfolie 30 cm' => 'boh'];
function stock_team($it)
{
    if (!empty($it['team']) && in_array($it['team'], ['foh', 'boh', 'all'], true)) return $it['team'];
    if (isset(STOCK_ITEM_TEAM[$it['name']])) return STOCK_ITEM_TEAM[$it['name']];
    if (empty($it['group'])) return 'all';   // old lists without groups: everyone sees everything
    return STOCK_GROUP_TEAM[$it['group']] ?? 'boh';
}
function stock_counts_log() { $f = sd_path('stock-counts.jsonl'); return is_file($f) ? array_values(array_filter(array_map(fn($l) => json_decode($l, true), file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)))) : []; }

function stock_update(callable $fn) { stock_data(); return sd_update('stock.json', $fn); }
const STOCK_ST = ['ok' => 'Genoeg', 'low' => 'Bijna op', 'out' => 'Op'];

function stock_handle($act, $isAdmin)
{
    $uid = current_user()['id'];
    if ($act === 'stock_mark') {
        $id = (string)($_POST['item'] ?? ''); $st = (string)($_POST['status'] ?? ''); $note = mb_substr(trim((string)($_POST['qty'] ?? '')), 0, 60);
        if (!isset(STOCK_ST[$st])) return false;
        $name = '';
        stock_update(function ($d) use ($id, $st, $note, $uid, &$name) {
            foreach ($d['items'] as &$it) if ($it['id'] === $id) { $it['status'] = $st; $it['qty'] = $st === 'ok' ? '' : $note; $it['marked_by'] = $uid; $it['marked_at'] = date('c'); $name = $it['name']; }
            unset($it); return $d;
        });
        if ($name !== '') flash($name . ': ' . strtolower(STOCK_ST[$st]) . '.');
        return true;
    }
    if ($act === 'stock_count') {
        $in = (array)($_POST['c'] ?? []); $counts = []; $team = user_team(); $bad = '';
        foreach ($in as $id => $raw) {
            $raw = str_replace(',', '.', trim((string)$raw)); if ($raw === '') continue;
            if (!is_numeric($raw) || (float)$raw < 0) { $bad = (string)$id; break; }
            $counts[(string)$id] = round((float)$raw, 2);
        }
        if ($bad !== '') { flash('Een telling is geen geldig getal. Gebruik bv. 3 of 1,5.', 'err'); return true; }
        if (!$counts) { flash('Vul minstens één product in.', 'err'); return true; }
        $low = [];
        stock_update(function ($d) use ($counts, $uid, $team, &$low) {
            foreach ($d['items'] as &$it) {
                if (!isset($counts[$it['id']]) || !team_sees(stock_team($it), $team)) continue;
                $n = $counts[$it['id']]; $min = (float)($it['min'] ?? 0);
                $it['count'] = $n; $it['counted_at'] = date('c'); $it['counted_by'] = $uid;
                $st = $n <= 0 ? 'out' : ($min > 0 && $n <= $min ? 'low' : 'ok');
                if ($st !== 'ok') { $it['status'] = $st; $it['qty'] = 'nog ' . rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',') . ' ' . ($it['unit'] ?? ''); $it['marked_by'] = $uid; $it['marked_at'] = date('c'); $low[] = $it['name']; }
                elseif ($it['status'] !== 'ok') { $it['status'] = 'ok'; $it['qty'] = ''; $it['marked_by'] = $uid; $it['marked_at'] = date('c'); }
            }
            unset($it); return $d;
        });
        sd_ensure_dir();
        file_put_contents(sd_path('stock-counts.jsonl'), json_encode(['at' => date('c'), 'by' => $uid, 'team' => $team, 'counts' => $counts], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        flash('Telling bewaard: ' . count($counts) . ' producten.' . ($low ? ' Op de bestellijst: ' . implode(', ', array_slice($low, 0, 8)) . (count($low) > 8 ? ' en ' . (count($low) - 8) . ' meer' : '') . '.' : ''), $low ? 'warn' : 'ok');
        return true;
    }
    if (!$isAdmin) return false;
    if ($act === 'stock_mail_cfg') {
        $mail = trim((string)($_POST['stock_email'] ?? '')); $time = (string)($_POST['stock_time'] ?? '11:00');
        if ($mail !== '' && !filter_var($mail, FILTER_VALIDATE_EMAIL)) { flash('Dat e-mailadres klopt niet.', 'err'); return true; }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) $time = '11:00';
        sd_update('settings.json', function ($x) use ($mail, $time) { $x['stock_email'] = $mail; $x['stock_time'] = $time; return $x; });
        flash($mail === '' ? 'Dagelijkse voorraadmail staat uit.' : 'Dagelijkse voorraadmail gaat elke dag om ' . $time . ' naar ' . $mail . ' (alleen als er iets bijna op of op is).');
        return true;
    }
    if ($act === 'stock_import') {
        if (!stock_master()) { flash('Geen stocklijst gevonden (staff/includes/stock-master.json).', 'err'); return true; }
        $res = [0, 0]; stock_update(function ($d) use (&$res) { [$d, $a, $u] = stock_merge_master($d); $res = [$a, $u]; return $d; });
        flash('Stocklijst geladen: ' . $res[0] . ' nieuwe producten, ' . $res[1] . ' bijgewerkt. Wat al op “bijna op” of “op” stond, blijft zo.'); return true;
    }
    if ($act === 'stock_mail_test') { $r = stock_mail_send(true); flash('Voorraadmail: ' . rtrim($r, '.') . '.', str_starts_with($r, 'verstuurd') ? 'ok' : 'err'); return true; }
    if ($act === 'stock_item') {
        $id = (string)($_POST['item'] ?? ''); $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60);
        $unit = mb_substr(trim((string)($_POST['unit'] ?? '')), 0, 20); $sup = mb_substr(trim((string)($_POST['supplier'] ?? '')), 0, 60);
        if ($name === '') { flash('Geef een productnaam.', 'err'); return true; }
        stock_update(function ($d) use ($id, $name, $unit, $sup) {
            $found = false;
            foreach ($d['items'] as &$it) if ($it['id'] === $id) { $it['name'] = $name; $it['unit'] = $unit; $it['supplier'] = $sup; $found = true; }
            unset($it);
            if (!$found) $d['items'][] = ['id' => sd_id('p'), 'name' => $name, 'unit' => $unit, 'supplier' => $sup, 'status' => 'ok'];
            return $d;
        });
        flash('Product bewaard: ' . $name . '.'); return true;
    }
    if ($act === 'stock_del') {
        $id = (string)($_POST['item'] ?? '');
        stock_update(function ($d) use ($id) { $d['items'] = array_values(array_filter($d['items'], fn($x) => $x['id'] !== $id)); return $d; });
        flash('Product verwijderd.'); return true;
    }
    if ($act === 'stock_supplier') {
        $name = mb_substr(trim((string)($_POST['name'] ?? '')), 0, 60); $phone = preg_replace('/[^0-9]/', '', (string)($_POST['phone'] ?? ''));
        $old = (string)($_POST['old'] ?? '');
        if ($name === '') { flash('Geef de naam van de leverancier.', 'err'); return true; }
        stock_update(function ($d) use ($name, $phone, $old) {
            $d['suppliers'] = array_values(array_filter($d['suppliers'], fn($s) => $s['name'] !== $old && $s['name'] !== $name));
            $d['suppliers'][] = ['name' => $name, 'phone' => $phone];
            if ($old !== '' && $old !== $name) foreach ($d['items'] as &$it) if ($it['supplier'] === $old) $it['supplier'] = $name;
            unset($it); return $d;
        });
        flash('Leverancier bewaard: ' . $name . '.'); return true;
    }
    if ($act === 'stock_ordered') {
        $sup = (string)($_POST['supplier'] ?? '');
        stock_update(function ($d) use ($sup, $uid) {
            $lines = [];
            foreach ($d['items'] as &$it) if ($it['supplier'] === $sup && $it['status'] !== 'ok') { $lines[] = $it['name'] . ($it['qty'] ? ' (' . $it['qty'] . ')' : ''); $it['status'] = 'ok'; $it['qty'] = ''; }
            unset($it);
            $d['orders'][] = ['supplier' => $sup, 'at' => date('c'), 'by' => $uid, 'lines' => $lines];
            $d['orders'] = array_slice($d['orders'], -100);
            return $d;
        });
        flash('Gemarkeerd als besteld bij ' . ($sup ?: 'onbekende leverancier') . '. De lijst staat terug op “genoeg”.'); return true;
    }
    return false;
}

function stock_staff_page()
{
    $d = stock_data(); $url = self_url('index.php', 'voorraad'); $team = user_team();
    $d['items'] = array_values(array_filter($d['items'], fn($it) => team_sees(stock_team($it), $team)));
    if (!empty($_GET['tel'])) { stock_count_page($d['items']); return; }
    echo '<h1 class="h">Voorraad</h1><p class="quiet">Zie je iets opraken? Zet het op <strong>bijna op</strong> of <strong>op</strong>. De zaakvoerder bestelt het.' . ($team === 'foh' ? ' Je ziet de drank en de zaalproducten; de keuken telt de rest.' : '') . '</p>';
    $last = array_values(array_filter(stock_counts_log(), fn($c) => team_sees($c['team'] ?? 'all', $team))); $lc = end($last);
    echo '<section class="card"><h2 class="h2">Telling</h2><p class="quiet">' . ($lc ? 'Laatste telling: ' . e(nl_short($lc['at']) . ' ' . hhmm($lc['at'])) . ' door ' . e(user_name($lc['by'])) . ' (' . count($lc['counts']) . ' producten).' : 'Nog geen telling gedaan.') . ' Tel elke zondag na sluiten. Wat onder het minimum zit, komt vanzelf op de bestellijst.</p>'
       . '<a class="btn btn-brass" href="' . e(self_url('index.php', 'voorraad', ['tel' => 1])) . '">Start telling</a></section>';
    $useGroup = (bool)array_filter($d['items'], fn($x) => !empty($x['group']));
    $by = []; foreach ($d['items'] as $it) $by[($useGroup ? ($it['group'] ?? '') : $it['supplier']) ?: 'Overig'][] = $it; ksort($by);
    if (count($d['items']) > 25) echo '<label class="lbl" for="stq">Zoek product</label><input class="in" id="stq" type="search" placeholder="bv. zalm, nori, Asahi" autocomplete="off" style="margin-bottom:14px">'
        . '<script>document.getElementById("stq").addEventListener("input",function(){var q=this.value.trim().toLowerCase();document.querySelectorAll(".stock .st-row").forEach(function(r){r.hidden=q&&r.textContent.toLowerCase().indexOf(q)<0;});document.querySelectorAll(".stock-card").forEach(function(c){c.hidden=!c.querySelector(".st-row:not([hidden])");});});</script>';
    foreach ($by as $sup => $items) {
        echo '<section class="card stock-card"><h2 class="h2">' . e($sup) . '</h2><ul class="shifts stock">';
        foreach ($items as $it) {
            echo '<li class="st-row st-' . e($it['status']) . '"><div><strong>' . e($it['name']) . '</strong><span>' . ($it['status'] !== 'ok' ? e(STOCK_ST[$it['status']] . ($it['qty'] ? ' · ' . $it['qty'] : '') . ' · ' . user_name($it['marked_by'] ?? '') . ' ' . nl_short($it['marked_at'] ?? date('c'))) : e($it['unit'] . ((float)($it['min'] ?? 0) > 0 ? ' · bestellen onder ' . $it['min'] . ' ' . $it['unit'] : ''))) . '</span></div>'
               . '<form method="post" class="row-actions" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_mark"><input type="hidden" name="item" value="' . e($it['id']) . '">'
               . '<input class="in in-sm qty" name="qty" placeholder="hoeveel?" maxlength="60" aria-label="Hoeveel nodig">'
               . '<button class="btn btn-sm ' . ($it['status'] === 'low' ? 'btn-brass' : 'btn-line') . '" name="status" value="low">Bijna op</button>'
               . '<button class="btn btn-sm ' . ($it['status'] === 'out' ? 'btn-danger' : 'btn-line') . '" name="status" value="out">Op</button>'
               . ($it['status'] !== 'ok' ? '<button class="btn btn-sm btn-line" name="status" value="ok">Genoeg</button>' : '') . '</form></li>';
        }
        echo '</ul></section>';
    }
}

/** Weekly count: one form with every product of the user's team, grouped, in the fixed count unit. */
function stock_count_page(array $items)
{
    $by = []; foreach ($items as $it) $by[($it['group'] ?? '') ?: 'Overig'][] = $it; ksort($by);
    echo '<h1 class="h">Telling</h1><p class="quiet">Tel wat er staat, in de eenheid die erbij staat (fles, bak, doos …). Laat leeg wat je niet geteld hebt. 0 = op.</p>'
       . '<form method="post" class="form" action="' . e(self_url('index.php', 'voorraad')) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_count">';
    foreach ($by as $g => $list) {
        echo '<section class="card"><h2 class="h2">' . e($g) . '</h2><ul class="shifts stock">';
        foreach ($list as $it) {
            $hint = trim(($it['unit'] ?? '') . ((float)($it['min'] ?? 0) > 0 ? ' · min. ' . $it['min'] : '') . (isset($it['count']) ? ' · vorige: ' . rtrim(rtrim(number_format((float)$it['count'], 2, ',', ''), '0'), ',') . ' (' . nl_short($it['counted_at']) . ')' : ''), ' ·');
            echo '<li class="st-row"><div><label for="c_' . e($it['id']) . '"><strong>' . e($it['name']) . '</strong></label><span>' . e($hint) . '</span></div>'
               . '<input class="in in-sm qty" id="c_' . e($it['id']) . '" name="c[' . e($it['id']) . ']" inputmode="decimal" placeholder="aantal" autocomplete="off"></li>';
        }
        echo '</ul></section>';
    }
    echo '<div class="row-actions"><button class="btn btn-brass">Bewaar telling</button><a class="btn btn-line" href="' . e(self_url('index.php', 'voorraad')) . '">Annuleer</a></div></form>';
}

function stock_admin_page()
{
    $d = stock_data(); $url = self_url('admin.php', 'voorraad');
    $sups = []; foreach ($d['suppliers'] as $s) $sups[$s['name']] = $s;
    echo '<h1 class="h">Voorraad &amp; bestellen</h1>';
    echo stock_mail_card();
    $log = stock_counts_log(); $teamLast = [];
    foreach ($log as $c) $teamLast[$c['team'] ?? 'all'] = $c;
    $nPer = ['foh' => 0, 'boh' => 0]; foreach ($d['items'] as $it) { $t = stock_team($it); if ($t === 'all') { $nPer['foh']++; $nPer['boh']++; } else $nPer[$t]++; }
    echo '<section class="card"><h2 class="h2">Tellingen</h2><ul class="log">';
    foreach (TEAMS as $tk => $tl) { $c = $teamLast[$tk] ?? null; echo '<li><span class="t">' . e($tl) . '</span><span>' . $nPer[$tk] . ' producten · ' . ($c ? 'laatst geteld ' . e(nl_short($c['at']) . ' ' . hhmm($c['at'])) . ' door ' . e(user_name($c['by'])) . ' (' . count($c['counts']) . ' geteld)' : 'nog nooit geteld') . '</span></li>'; }
    echo '</ul><p class="small quiet">De zaal telt drank en zaalproducten, de keuken de rest. Wat bij een telling onder het minimum zit, staat hieronder op de bestellijst.</p></section>';
    if ($nm = count(stock_master())) echo '<section class="card"><h2 class="h2">Gedeelde stocklijst</h2><p class="quiet">' . $nm . ' producten in de stocklijst die ook Noren OS gebruikt (opgemaakt uit de leveranciersfacturen). Nieuwe producten worden toegevoegd, bestaande bijgewerkt; wat op “bijna op” of “op” staat, blijft staan.</p>'
        . '<form method="post" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_import"><button class="btn btn-line btn-sm">Productlijst bijwerken</button></form></section>';
    $need = array_filter($d['items'], fn($x) => $x['status'] !== 'ok');
    $by = []; foreach ($need as $it) $by[$it['supplier']][] = $it;
    if (!$by) echo '<section class="card"><p class="quiet">Niets aangeduid als bijna op of op.</p></section>';
    foreach ($by as $sup => $items) {
        $lines = array_map(fn($it) => '- ' . $it['name'] . ($it['qty'] ? ': ' . $it['qty'] : ($it['unit'] ? ' (' . $it['unit'] . ')' : '')), $items);
        $msg = 'Hallo' . ($sup ? ' ' . $sup : '') . ",\n\nGraag het volgende voor NANI, Gentplaats 3, Antwerpen:\n" . implode("\n", $lines) . "\n\nKunnen jullie de levering bevestigen? Dank je,\nNANI";
        $phone = $sups[$sup]['phone'] ?? '';
        echo '<section class="card"><h2 class="h2">' . e($sup ?: 'Nog geen leverancier gekozen') . '</h2><ul class="log">';
        foreach ($items as $it) echo '<li><span class="t">' . e(STOCK_ST[$it['status']]) . '</span><span>' . e($it['name'] . ($it['qty'] ? ' · ' . $it['qty'] : '') . (isset($it['last_price']) ? ' · laatst €' . number_format($it['last_price'], 2, ',', '') . ' excl. btw' . (!empty($it['last_date']) ? ' (' . date('d/m', strtotime($it['last_date'])) . ')' : '') : '') . ' · ' . user_name($it['marked_by'] ?? '')) . '</span></li>';
        echo '</ul><label class="lbl" for="m_' . md5($sup) . '">Bericht (pas aan voor je verstuurt)</label><textarea class="in" id="m_' . md5($sup) . '" rows="7">' . e($msg) . '</textarea><div class="row-actions">';
        if ($phone) echo '<a class="btn btn-brass btn-sm" target="_blank" rel="noopener" href="https://wa.me/' . e($phone) . '?text=' . rawurlencode($msg) . '">Open in WhatsApp</a>';
        else echo '<span class="small quiet">Voeg hieronder een gsm-nummer toe voor deze leverancier om meteen WhatsApp te openen.</span>';
        echo '<form method="post" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_ordered"><input type="hidden" name="supplier" value="' . e($sup) . '"><button class="btn btn-line btn-sm">Besteld, lijst leegmaken</button></form></div></section>';
    }
    // catalogue
    $supOpts = function ($sel) use ($sups) { $o = '<option value="">Overig</option>'; foreach ($sups as $n => $_) $o .= '<option' . ($n === $sel ? ' selected' : '') . '>' . e($n) . '</option>'; return $o; };
    echo '<section class="card scroll"><h2 class="h2">Producten</h2><table class="tbl"><thead><tr><th>Product</th><th>Eenheid</th><th>Leverancier</th><th></th></tr></thead><tbody>';
    foreach ($d['items'] as $it) echo '<tr><td colspan="4"><form method="post" class="inline-row" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_item"><input type="hidden" name="item" value="' . e($it['id']) . '">'
        . '<input class="in in-sm" name="name" value="' . e($it['name']) . '" aria-label="Product"><input class="in in-sm" name="unit" value="' . e($it['unit']) . '" aria-label="Eenheid"><select class="in in-sm" name="supplier" aria-label="Leverancier">' . $supOpts($it['supplier']) . '</select><button class="btn btn-sm btn-line">Bewaar</button></form>'
        . '<form method="post" class="inline-del" action="' . e($url) . '" data-confirm="' . e($it['name']) . ' verwijderen?">' . csrf_field() . '<input type="hidden" name="act" value="stock_del"><input type="hidden" name="item" value="' . e($it['id']) . '"><button class="link danger">verwijder</button></form></td></tr>';
    echo '<tr><td colspan="4"><form method="post" class="inline-row" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_item"><input class="in in-sm" name="name" placeholder="Nieuw product" aria-label="Nieuw product"><input class="in in-sm" name="unit" placeholder="eenheid" aria-label="Eenheid"><select class="in in-sm" name="supplier" aria-label="Leverancier">' . $supOpts('') . '</select><button class="btn btn-sm btn-brass">Toevoegen</button></form></td></tr></tbody></table></section>';
    echo '<section class="card"><h2 class="h2">Leveranciers</h2>';
    if (!$sups) echo '<p class="quiet small">Nog geen leveranciers. Voeg ze toe met hun gsm-nummer (internationaal, bv. 32470123456) voor WhatsApp.</p>';
    foreach ($sups as $s) echo '<form method="post" class="inline-row" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_supplier"><input type="hidden" name="old" value="' . e($s['name']) . '"><input class="in in-sm" name="name" value="' . e($s['name']) . '" aria-label="Naam"><input class="in in-sm" name="phone" value="' . e($s['phone']) . '" placeholder="gsm" aria-label="Gsm"><button class="btn btn-sm btn-line">Bewaar</button></form>';
    echo '<form method="post" class="inline-row" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_supplier"><input class="in in-sm" name="name" placeholder="Naam leverancier" aria-label="Naam leverancier"><input class="in in-sm" name="phone" placeholder="gsm (32470…)" aria-label="Gsm"><button class="btn btn-sm btn-brass">Toevoegen</button></form></section>';
    $hist = array_reverse($d['orders'] ?? []);
    if ($hist) { echo '<section class="card"><h2 class="h2">Laatst besteld</h2><ul class="log">'; foreach (array_slice($hist, 0, 10) as $o) echo '<li><span class="t">' . e(nl_short($o['at'])) . '</span><span>' . e(($o['supplier'] ?: 'Overig') . ': ' . implode(', ', $o['lines'])) . '</span></li>'; echo '</ul></section>'; }
}


/* ------------------------------------------------------------- daily stock e-mail
 * Once a day, from the time set in Admin → Voorraad, a short "bijna op / op" list per supplier goes to the
 * address set there. Off while no address is set. Nothing is sent on days when everything is "genoeg".
 * Triggered by staff/cron.php (run it daily) or, as a fallback, by the first staff/admin page view after that time.
 */
function stock_mail_build()
{
    require_once dirname(__DIR__, 2) . '/includes/order-lib.php';
    $d = stock_data(); $sups = []; foreach ($d['suppliers'] as $x) $sups[$x['name']] = $x;
    $need = array_filter($d['items'], fn($x) => ($x['status'] ?? 'ok') !== 'ok');
    if (!$need) return null;
    $by = []; foreach ($need as $it) $by[$it['supplier'] ?: 'Nog geen leverancier'][] = $it;
    ksort($by);
    $low = count(array_filter($need, fn($x) => $x['status'] === 'low')); $out = count($need) - $low;
    $sub = 'NANI · voorraad ' . date('d/m') . ': ' . ($out ? $out . ' op' : '') . ($out && $low ? ', ' : '') . ($low ? $low . ' bijna op' : '');
    $txt = ["Voorraad " . date('d/m/Y') . ", aangeduid door het team:", ''];
    $html = '';
    foreach ($by as $sup => $items) {
        $txt[] = strtoupper($sup);
        $html .= '<h3 style="font:600 15px Arial,sans-serif;color:#5E3520;margin:18px 0 6px">' . e($sup) . '</h3><table role="presentation" style="width:100%;border-collapse:collapse;font:14px Arial,sans-serif;color:#141210">';
        foreach ($items as $it) {
            $line = $it['name'] . ($it['qty'] ? ': ' . $it['qty'] : '') . ' (' . STOCK_ST[$it['status']] . ', ' . user_name($it['marked_by'] ?? '') . (isset($it['marked_at']) ? ' ' . date('d/m H:i', strtotime($it['marked_at'])) : '') . ')';
            $txt[] = '- ' . $line;
            $html .= '<tr><td style="padding:5px 0;border-bottom:1px solid #e3d8c4">' . e($it['name']) . ($it['qty'] ? ' <span style="color:#5E3520">· ' . e($it['qty']) . '</span>' : '') . '</td>'
                   . '<td style="padding:5px 0;border-bottom:1px solid #e3d8c4;text-align:right;color:' . ($it['status'] === 'out' ? '#B0352B' : '#5E3520') . '">' . e(STOCK_ST[$it['status']]) . '</td></tr>';
        }
        $html .= '</table>';
        if (!empty($sups[$sup]['phone'])) {
            $msg = "Hallo $sup,\n\nGraag het volgende voor NANI, Gentplaats 3, Antwerpen:\n" . implode("\n", array_map(fn($it) => '- ' . $it['name'] . ($it['qty'] ? ': ' . $it['qty'] : ($it['unit'] ? ' (' . $it['unit'] . ')' : '')), $items)) . "\n\nKunnen jullie de levering bevestigen? Dank je,\nNANI";
            $wa = 'https://wa.me/' . $sups[$sup]['phone'] . '?text=' . rawurlencode($msg);
            $txt[] = 'Bestellen via WhatsApp: ' . $wa;
            $html .= '<p style="margin:8px 0 0"><a href="' . e($wa) . '" style="font:600 13px Arial,sans-serif;color:#5E3520">Bestelling openen in WhatsApp</a></p>';
        }
        $txt[] = '';
    }
    $admin = site_host() . BASE . '/staff/admin.php?p=voorraad';
    $txt[] = 'Alles bekijken: ' . $admin;
    $html .= '<p style="margin:22px 0 0;font:13px Arial,sans-serif"><a href="' . e($admin) . '" style="color:#5E3520">Open Voorraad in de admin</a></p>';
    return [$sub, implode("\n", $txt), mail_wrap('Voorraad ' . date('d/m'), $html)];
}

function stock_mail_send($force = false)
{
    $s = settings(); $to = trim((string)($s['stock_email'] ?? ''));
    if ($to === '') return 'uit (geen e-mailadres ingesteld)';
    $today = date('Y-m-d');
    if (!$force && ($s['stock_mail_day'] ?? '') === $today) return 'vandaag al verstuurd';
    $m = stock_mail_build();
    if (!$force) sd_update('settings.json', function ($x) use ($today) { $x['stock_mail_day'] = $today; return $x; });
    if (!$m) return 'niets bijna op of op, geen mail nodig';
    [$sub, $txt, $html] = $m;
    $ok = postmark_send($to, $sub, $txt, $html);
    sd_update('settings.json', function ($x) use ($ok, $force, $today) { $x['stock_mail_log'][] = ['at' => date('c'), 'ok' => $ok, 'test' => $force]; $x['stock_mail_log'] = array_slice($x['stock_mail_log'], -20); if (!$ok && !$force) { unset($x['stock_mail_day']); $x['stock_mail_retry'] = time() + 3600; } return $x; });
    return $ok ? 'verstuurd naar ' . $to : 'versturen mislukt: ' . (postmark_last_error() ?: 'onbekende fout');
}

function stock_mail_maybe_send()
{
    $s = settings();
    if (trim((string)($s['stock_email'] ?? '')) === '' || ($s['stock_mail_day'] ?? '') === date('Y-m-d')) return;
    if (time() < strtotime(date('Y-m-d') . ' ' . ($s['stock_time'] ?? '11:00'))) return;
    if (($s['stock_mail_retry'] ?? 0) > time()) return;   // last attempt failed: try again in an hour, not on every page view
    stock_mail_send(false);
}

function stock_mail_card()
{
    $s = settings(); $url = self_url('admin.php', 'voorraad'); $on = trim((string)($s['stock_email'] ?? '')) !== '';
    $log = (array)($s['stock_mail_log'] ?? []); $last = $log ? end($log) : null;
    return '<section class="card"><h2 class="h2">Dagelijkse voorraadmail</h2><p class="quiet">Elke dag één mail met wat het team als bijna op of op heeft aangeduid, per leverancier, met een WhatsApp-link om te bestellen. Geen mail op dagen dat alles genoeg is. '
        . ($on ? 'Staat <strong>aan</strong>.' : 'Staat <strong>uit</strong> tot je een e-mailadres invult.') . '</p>'
        . '<form method="post" class="form" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_mail_cfg">'
        . '<div class="row2"><div><label class="lbl" for="sm">Naar welk e-mailadres? (leeg = uit)</label><input class="in" id="sm" type="email" name="stock_email" value="' . e($s['stock_email'] ?? '') . '"></div>'
        . '<div><label class="lbl" for="stt">Vanaf welk uur?</label><input class="in" id="stt" type="time" name="stock_time" value="' . e($s['stock_time'] ?? '11:00') . '"></div></div>'
        . '<div class="row-actions"><button class="btn btn-brass btn-sm">Bewaar</button></div></form>'
        . ($on ? '<form method="post" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_mail_test"><button class="btn btn-line btn-sm">Stuur nu een test</button></form>' : '')
        . ($last ? '<p class="small quiet">Laatste poging: ' . e(date('d/m H:i', strtotime($last['at']))) . ($last['ok'] ? ', verstuurd' : ', mislukt') . ($last['test'] ? ' (test)' : '') . '.</p>' : '')
        . '</section>';
}
