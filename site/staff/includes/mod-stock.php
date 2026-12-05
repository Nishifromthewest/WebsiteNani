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

function stock_data()
{
    $d = sd_read('stock.json', []);
    if (!$d) {
        $d = ['suppliers' => [], 'items' => []];
        foreach (STOCK_SEED as [$n, $u]) $d['items'][] = ['id' => sd_id('p'), 'name' => $n, 'unit' => $u, 'supplier' => '', 'status' => 'ok'];
        sd_update('stock.json', fn($x) => $x ?: $d);
    }
    return $d;
}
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
    if (!$isAdmin) return false;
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
    $d = stock_data(); $url = self_url('index.php', 'voorraad');
    echo '<h1 class="h">Voorraad</h1><p class="quiet">Zie je iets opraken? Zet het op <strong>bijna op</strong> of <strong>op</strong>. De zaakvoerder bestelt het.</p>';
    $by = []; foreach ($d['items'] as $it) $by[$it['supplier'] ?: 'Overig'][] = $it; ksort($by);
    foreach ($by as $sup => $items) {
        echo '<section class="card"><h2 class="h2">' . e($sup) . '</h2><ul class="shifts stock">';
        foreach ($items as $it) {
            echo '<li class="st-row st-' . e($it['status']) . '"><div><strong>' . e($it['name']) . '</strong><span>' . ($it['status'] !== 'ok' ? e(STOCK_ST[$it['status']] . ($it['qty'] ? ' · ' . $it['qty'] : '') . ' · ' . user_name($it['marked_by'] ?? '') . ' ' . nl_short($it['marked_at'] ?? date('c'))) : e($it['unit'])) . '</span></div>'
               . '<form method="post" class="row-actions" action="' . e($url) . '">' . csrf_field() . '<input type="hidden" name="act" value="stock_mark"><input type="hidden" name="item" value="' . e($it['id']) . '">'
               . '<input class="in in-sm qty" name="qty" placeholder="hoeveel?" maxlength="60" aria-label="Hoeveel nodig">'
               . '<button class="btn btn-sm ' . ($it['status'] === 'low' ? 'btn-brass' : 'btn-line') . '" name="status" value="low">Bijna op</button>'
               . '<button class="btn btn-sm ' . ($it['status'] === 'out' ? 'btn-danger' : 'btn-line') . '" name="status" value="out">Op</button>'
               . ($it['status'] !== 'ok' ? '<button class="btn btn-sm btn-line" name="status" value="ok">Genoeg</button>' : '') . '</form></li>';
        }
        echo '</ul></section>';
    }
}

function stock_admin_page()
{
    $d = stock_data(); $url = self_url('admin.php', 'voorraad');
    $sups = []; foreach ($d['suppliers'] as $s) $sups[$s['name']] = $s;
    echo '<h1 class="h">Voorraad &amp; bestellen</h1>';
    $need = array_filter($d['items'], fn($x) => $x['status'] !== 'ok');
    $by = []; foreach ($need as $it) $by[$it['supplier']][] = $it;
    if (!$by) echo '<section class="card"><p class="quiet">Niets aangeduid als bijna op of op.</p></section>';
    foreach ($by as $sup => $items) {
        $lines = array_map(fn($it) => '- ' . $it['name'] . ($it['qty'] ? ': ' . $it['qty'] : ($it['unit'] ? ' (' . $it['unit'] . ')' : '')), $items);
        $msg = 'Hallo' . ($sup ? ' ' . $sup : '') . ",\n\nGraag het volgende voor NANI, Gentplaats 3, Antwerpen:\n" . implode("\n", $lines) . "\n\nKunnen jullie de levering bevestigen? Dank je,\nNANI";
        $phone = $sups[$sup]['phone'] ?? '';
        echo '<section class="card"><h2 class="h2">' . e($sup ?: 'Nog geen leverancier gekozen') . '</h2><ul class="log">';
        foreach ($items as $it) echo '<li><span class="t">' . e(STOCK_ST[$it['status']]) . '</span><span>' . e($it['name'] . ($it['qty'] ? ' · ' . $it['qty'] : '') . ' · ' . user_name($it['marked_by'] ?? '')) . '</span></li>';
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
