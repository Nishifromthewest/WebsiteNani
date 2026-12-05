<?php
/**
 * mod-menu.php — Admin → Menu (edit dishes, prices, sold out, allergens) and the staff "Kaart" tab
 * (allergen lookup + sold out toggle).
 */
require_once dirname(__DIR__, 2) . '/includes/menu.php';

/** Apply $fn to the item with $id inside the menu, save, return true if found. */
function menu_edit_item($id, callable $fn)
{
    $m = menu_data(); $found = false;
    foreach ($m['categories'] as &$c) foreach ($c['subs'] as &$s) foreach ($s['items'] as $k => &$it) {
        if ($it['id'] === $id) { $res = $fn($it); if ($res === 'delete') unset($s['items'][$k]); $found = true; }
    }
    unset($c, $s, $it);
    foreach ($m['categories'] as &$c) foreach ($c['subs'] as &$s) $s['items'] = array_values($s['items']);
    unset($c, $s);
    if ($found) menu_save($m);
    return $found;
}
function price_ok($p) { return (bool)preg_match('/^\d{1,4}([.,]\d{1,2})?$/', trim((string)$p)); }
function price_norm($p) { return number_format((float)str_replace(',', '.', trim((string)$p)), 2, '.', ''); }
function menu_log($text) { sd_update('menu-log.json', function ($l) use ($text) { $l[] = ['at' => date('c'), 'by' => current_user()['id'] ?? '?', 'text' => $text]; return array_slice($l, -300); }); }

/* ------------------------------------------------------------- admin actions */
function menu_handle($act)
{
    $id = (string)($_POST['item'] ?? '');
    $items = menu_items();
    if ($act === 'menu_soldout' && isset($items[$id])) {
        $on = !empty($_POST['on']);
        menu_edit_item($id, function (&$it) use ($on) { $it['sold_out'] = $on; });
        menu_log(mt($items[$id]['name'], 'nl') . ($on ? ' uitverkocht' : ' terug beschikbaar'));
        flash(mt($items[$id]['name'], 'nl') . ($on ? ' staat op uitverkocht.' : ' is terug beschikbaar.'));
        return true;
    }
    if ($act === 'menu_price' && isset($items[$id])) {
        $p = (string)($_POST['price'] ?? '');
        if (!price_ok($p)) { flash('Geef een prijs zoals 12.50.', 'err'); return true; }
        $old = $items[$id]['price']; $new = price_norm($p);
        if ($old !== $new) { menu_edit_item($id, function (&$it) use ($new) { $it['price'] = $new; }); menu_log(mt($items[$id]['name'], 'nl') . ": $old → $new"); flash(mt($items[$id]['name'], 'nl') . ": prijs $old → $new."); }
        return true;
    }
    if ($act === 'menu_save' && isset($items[$id])) {
        $p = (string)($_POST['price'] ?? '');
        $en = trim((string)($_POST['name_en'] ?? '')); $nl = trim((string)($_POST['name_nl'] ?? ''));
        if ($en === '' && $nl === '') { flash('Een gerecht heeft een naam nodig.', 'err'); return true; }
        if (!price_ok($p)) { flash('Geef een prijs zoals 12.50.', 'err'); return true; }
        $al = array_values(array_intersect(array_keys(ALLERGENS), (array)($_POST['allergens'] ?? [])));
        $chkName = mb_substr(trim((string)($_POST['checked_name'] ?? '')), 0, 60);
        if (!empty($_POST['allergens_checked']) && empty($items[$id]['allergens_checked'])) {
            if ($chkName === '') { flash('Vul in wie de allergenen heeft nagekeken.', 'err'); $_GET['edit'] = $id; return true; }
            if (!$al && empty($_POST['none_confirm'])) { flash('Geen enkel allergeen aangevinkt. Bevestig apart dat dit gerecht echt geen van de 14 allergenen bevat.', 'err'); $_GET['edit'] = $id; return true; }
        }
        menu_edit_item($id, function (&$it) use ($en, $nl, $p, $al, $chkName) {
            $it['name'] = ['en' => mb_substr($en, 0, 80), 'nl' => mb_substr($nl, 0, 80)];
            $it['desc'] = ['en' => mb_substr(trim((string)($_POST['desc_en'] ?? '')), 0, 300), 'nl' => mb_substr(trim((string)($_POST['desc_nl'] ?? '')), 0, 300)];
            $it['price'] = price_norm($p);
            $it['diet'] = array_values(array_intersect(['veg', 'spicy'], (array)($_POST['diet'] ?? [])));
            $it['tags'] = array_values(array_intersect(['house', 'new'], (array)($_POST['tags'] ?? [])));
            $it['allergens'] = $al;
            $was = !empty($it['allergens_checked']);
            $it['allergens_checked'] = !empty($_POST['allergens_checked']);
            if ($it['allergens_checked'] && !$was) { $it['allergens_checked_by'] = current_user()['id'] ?? '?'; $it['allergens_checked_name'] = $chkName; $it['allergens_checked_at'] = date('c'); }
            if (!$it['allergens_checked']) unset($it['allergens_checked_by'], $it['allergens_checked_name'], $it['allergens_checked_at']);
            $it['sold_out'] = !empty($_POST['sold_out']);
            $it['online'] = !empty($_POST['online']);
        });
        menu_log('Gerecht aangepast: ' . ($nl ?: $en));
        flash('Opgeslagen: ' . ($nl ?: $en) . '. De website is meteen bijgewerkt.');
        return true;
    }
    if ($act === 'menu_add') {
        [$ci, $si] = array_map('intval', explode(':', (string)($_POST['where'] ?? '0:0')) + [0, 0]);
        $en = trim((string)($_POST['name_en'] ?? '')); $nl = trim((string)($_POST['name_nl'] ?? '')); $p = (string)($_POST['price'] ?? '');
        $m = menu_data();
        if (!isset($m['categories'][$ci]['subs'][$si])) { flash('Kies een rubriek.', 'err'); return true; }
        if (($en === '' && $nl === '') || !price_ok($p)) { flash('Geef een naam en een prijs zoals 12.50.', 'err'); return true; }
        $base = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $en ?: $nl) ?: 'gerecht')), '-') ?: 'gerecht';
        $newId = $base; $n = 2; while (isset($items[$newId])) $newId = $base . '-' . $n++;
        $m['categories'][$ci]['subs'][$si]['items'][] = ['id' => $newId, 'name' => ['en' => $en ?: $nl, 'nl' => $nl ?: $en], 'desc' => ['en' => '', 'nl' => ''],
            'price' => price_norm($p), 'diet' => [], 'tags' => ['new'], 'allergens' => [], 'allergens_checked' => false, 'sold_out' => false, 'online' => true];
        menu_save($m); menu_log('Nieuw gerecht: ' . ($nl ?: $en));
        flash('Toegevoegd: ' . ($nl ?: $en) . '. Vul nu de beschrijving en allergenen aan.');
        $_GET['edit'] = $newId;
        return true;
    }
    if ($act === 'menu_al_confirm') {
        // Kitchen sign-off from the review list: only dishes ticked one by one. One read, one save.
        $ok = array_flip(array_map('strval', (array)($_POST['ok'] ?? [])));
        $chkName = mb_substr(trim((string)($_POST['checked_name'] ?? '')), 0, 60);
        if (!$ok) { flash('Vink eerst de gerechten aan die je hebt nagekeken.', 'err'); return true; }
        if ($chkName === '') { flash('Vul in wie de allergenen heeft nagekeken.', 'err'); return true; }
        $m = menu_data(); $n = 0; $who = current_user()['id'] ?? '?';
        foreach ($m['categories'] as &$c) foreach ($c['subs'] as &$sb) foreach ($sb['items'] as &$it)
            if (isset($ok[$it['id']]) && empty($it['allergens_checked']) && menu_al_bulk_ok($it)) { $it['allergens_checked'] = true; $it['allergens_checked_by'] = $who; $it['allergens_checked_name'] = $chkName; $it['allergens_checked_at'] = date('c'); $n++; }
        unset($c, $sb, $it);
        if ($n) { menu_save($m); menu_log("Allergenen nagekeken door $chkName: $n gerechten"); }
        flash($n . ' gerecht' . ($n === 1 ? '' : 'en') . ' nagekeken. Hun allergenen staan nu op de website.');
        return true;
    }
    if ($act === 'menu_del' && isset($items[$id])) {
        menu_edit_item($id, fn(&$it) => 'delete');
        menu_log('Verwijderd: ' . mt($items[$id]['name'], 'nl'));
        flash('Verwijderd: ' . mt($items[$id]['name'], 'nl') . '. Oude bestellingen blijven bewaard.');
        return true;
    }
    if ($act === 'menu_move' && isset($items[$id])) {
        $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        $m = menu_data(); [$ci, $si, $ii] = $items[$id]['_pos'];
        $list = &$m['categories'][$ci]['subs'][$si]['items'];
        $j = $ii + $dir;
        if (isset($list[$j])) { [$list[$ii], $list[$j]] = [$list[$j], $list[$ii]]; menu_save($m); }
        unset($list);
        return true;
    }
    return false;
}

/* ------------------------------------------------------------- admin page */
function menu_page()
{
    $m = menu_data(); $edit = (string)($_GET['edit'] ?? ''); $q = trim((string)($_GET['q'] ?? ''));
    $url = fn($extra = []) => self_url('admin.php', 'menu', $extra);
    $total = 0; $out = 0; $noAl = 0;
    foreach (menu_items() as $it) { $total++; if (!empty($it['sold_out'])) $out++; if (empty($it['allergens_checked'])) $noAl++; }
    echo '<h1 class="h">Menu</h1><p class="quiet">Wat je hier wijzigt, staat meteen op de website, de afhaalpagina en online bestellen. Prijzen zonder €-teken, met een punt: 12.50.</p>';
    echo '<div class="stats"><div><span class="lbl">Gerechten</span><strong>' . $total . '</strong></div><div><span class="lbl">Uitverkocht</span><strong>' . $out . '</strong></div><div><span class="lbl">Allergenen nog na te kijken</span><strong>' . $noAl . '</strong></div></div>';
    if (($_GET['al'] ?? '') === '1') { menu_allergen_review($m, $url); return; }
    if ($noAl) echo '<p class="flash flash-warn"><a class="btn btn-sm btn-brass" style="float:right;margin-left:12px" href="' . e($url(['al' => '1'])) . '">Allergenen nakijken in één lijst</a>Allergenen zijn wettelijk verplicht. Operations heeft per gerecht een voorstel ingevuld (op basis van beschrijving en standaardrecept), maar alleen de keuken weet wat er echt in zit: open elk gerecht, kijk de aangevinkte allergenen en de lijst “na te kijken” na op etiket en recept, en vink dan “nagekeken” aan. Pas dan verschijnen ze op de website.</p>';
    echo '<form method="get" class="filters" action="' . e(self_url('admin.php')) . '"><input type="hidden" name="p" value="menu"><label><span class="lbl">Zoek gerecht</span><input class="in" name="q" value="' . e($q) . '" placeholder="bv. zalm"></label><button class="btn btn-line btn-sm">Zoek</button>' . ($q !== '' ? '<a class="btn-text" href="' . e($url()) . '">Alles tonen</a>' : '') . '</form>';

    foreach ($m['categories'] as $ci => $c) {
        $rows = '';
        foreach ($c['subs'] as $si => $s) {
            $sh = '';
            foreach ($s['items'] as $it) {
                $name = mt($it['name'], 'nl'); $en = mt($it['name'], 'en');
                if ($q !== '' && stripos($name . ' ' . $en . ' ' . mt($it['desc'], 'nl'), $q) === false) continue;
                $badges = (!empty($it['sold_out']) ? '<span class="status st-nee">Uitverkocht</span>' : '') . (empty($it['allergens_checked']) ? '<span class="status st-open">Allergenen?</span>' : '') . ((isset($it['online']) && !$it['online']) ? '<span class="status">Niet online</span>' : '');
                $sh .= '<li class="mi' . (!empty($it['sold_out']) ? ' is-out' : '') . '"><div class="mi-main"><strong>' . e($name) . '</strong>' . ($en !== $name ? '<span class="quiet small">' . e($en) . '</span>' : '') . '<span class="mi-badges">' . $badges . '</span></div>'
                    . '<div class="row-actions">'
                    . '<form method="post" class="price-form" action="' . e($url(['q' => $q])) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_price"><input type="hidden" name="item" value="' . e($it['id']) . '"><input class="in in-sm price-in" name="price" value="' . e($it['price']) . '" inputmode="decimal" aria-label="Prijs ' . e($name) . '"><button class="btn btn-sm btn-line">OK</button></form>'
                    . '<form method="post" action="' . e($url(['q' => $q])) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_soldout"><input type="hidden" name="item" value="' . e($it['id']) . '"><input type="hidden" name="on" value="' . (empty($it['sold_out']) ? '1' : '') . '"><button class="btn btn-sm ' . (empty($it['sold_out']) ? 'btn-line' : 'btn-brass') . '">' . (empty($it['sold_out']) ? 'Uitverkocht' : 'Terug beschikbaar') . '</button></form>'
                    . '<a class="btn btn-sm btn-line" href="' . e($url(['edit' => $it['id'], 'q' => $q])) . '#e-' . e($it['id']) . '">Bewerk</a></div>';
                if ($edit === $it['id']) $sh .= menu_edit_form($it, $url(['q' => $q]));
                $sh .= '</li>';
            }
            if ($sh !== '' || $q === '') $rows .= (mt($s['name'], 'nl') !== '' ? '<h3 class="lbl sub-h">' . e(mt($s['name'], 'nl')) . '</h3>' : '') . '<ul class="shifts menu-admin">' . $sh . '</ul>';
        }
        if ($q !== '' && strpos($rows, '<li') === false) continue;
        echo '<section class="card"><h2 class="h2"><span class="kanji" lang="ja">' . e($c['kanji'] ?? '') . '</span> ' . e(mt($c['name'], 'nl')) . ' <span class="quiet small">· ' . e(mt($c['name'], 'en')) . '</span></h2>' . $rows . '</section>';
    }
    // add form
    $opts = '';
    foreach ($m['categories'] as $ci => $c) foreach ($c['subs'] as $si => $s) $opts .= '<option value="' . $ci . ':' . $si . '">' . e(mt($c['name'], 'nl') . (mt($s['name'], 'nl') !== '' ? ' › ' . mt($s['name'], 'nl') : '')) . '</option>';
    echo '<section class="card"><h2 class="h2">Gerecht toevoegen</h2><form method="post" class="form grid-form" action="' . e($url()) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_add">'
       . '<label class="span2"><span class="lbl">Rubriek</span><select class="in" name="where">' . $opts . '</select></label>'
       . '<label><span class="lbl">Prijs</span><input class="in" name="price" inputmode="decimal" placeholder="12.50" required></label>'
       . '<label><span class="lbl">Naam (Nederlands)</span><input class="in" name="name_nl" maxlength="80"></label>'
       . '<label><span class="lbl">Naam (English)</span><input class="in" name="name_en" maxlength="80"></label>'
       . '<button class="btn btn-brass">Toevoegen</button></form></section>';
    $log = array_reverse(sd_read('menu-log.json', []));
    if ($log) { echo '<section class="card"><h2 class="h2">Laatste wijzigingen</h2><ul class="log">'; foreach (array_slice($log, 0, 12) as $l) echo '<li><span class="t">' . e(nl_short($l['at']) . ' ' . hhmm($l['at'])) . '</span><span>' . e($l['text']) . ' · ' . e(user_name($l['by'])) . '</span></li>'; echo '</ul></section>'; }
}

function menu_edit_form($it, $action)
{
    $chk = fn($cond) => $cond ? ' checked' : '';
    $h = '<form method="post" class="form edit-form" id="e-' . e($it['id']) . '" action="' . e($action) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_save"><input type="hidden" name="item" value="' . e($it['id']) . '">'
       . '<div class="row2"><div><label class="lbl" for="nn_' . e($it['id']) . '">Naam (Nederlands)</label><input class="in" id="nn_' . e($it['id']) . '" name="name_nl" value="' . e($it['name']['nl'] ?? '') . '" maxlength="80"></div>'
       . '<div><label class="lbl" for="ne_' . e($it['id']) . '">Naam (English)</label><input class="in" id="ne_' . e($it['id']) . '" name="name_en" value="' . e($it['name']['en'] ?? '') . '" maxlength="80"></div></div>'
       . '<div class="row2"><div><label class="lbl" for="dn_' . e($it['id']) . '">Beschrijving (Nederlands)</label><textarea class="in" id="dn_' . e($it['id']) . '" name="desc_nl" rows="2" maxlength="300">' . e($it['desc']['nl'] ?? '') . '</textarea></div>'
       . '<div><label class="lbl" for="de_' . e($it['id']) . '">Beschrijving (English)</label><textarea class="in" id="de_' . e($it['id']) . '" name="desc_en" rows="2" maxlength="300">' . e($it['desc']['en'] ?? '') . '</textarea></div></div>'
       . '<div class="row2"><div><label class="lbl" for="pr_' . e($it['id']) . '">Prijs</label><input class="in" id="pr_' . e($it['id']) . '" name="price" value="' . e($it['price']) . '" inputmode="decimal" required></div>'
       . '<fieldset><legend class="lbl">Labels</legend><div class="chips">'
       . '<label class="chip"><input type="checkbox" name="diet[]" value="veg"' . $chk(in_array('veg', $it['diet'] ?? [], true)) . '><span>Veg</span></label>'
       . '<label class="chip"><input type="checkbox" name="diet[]" value="spicy"' . $chk(in_array('spicy', $it['diet'] ?? [], true)) . '><span>Pikant</span></label>'
       . '<label class="chip"><input type="checkbox" name="tags[]" value="house"' . $chk(in_array('house', $it['tags'] ?? [], true)) . '><span>Huis</span></label>'
       . '<label class="chip"><input type="checkbox" name="tags[]" value="new"' . $chk(in_array('new', $it['tags'] ?? [], true)) . '><span>Nieuw</span></label>'
       . '<label class="chip"><input type="checkbox" name="sold_out" value="1"' . $chk(!empty($it['sold_out'])) . '><span>Uitverkocht</span></label>'
       . '<label class="chip"><input type="checkbox" name="online" value="1"' . $chk(!isset($it['online']) || $it['online']) . '><span>Online te bestellen</span></label>'
       . '</div></fieldset></div>'
       . '<fieldset><legend class="lbl">Allergenen (de 14 verplichte)</legend><div class="chips">';
    foreach (ALLERGENS as $k => $n) $h .= '<label class="chip"><input type="checkbox" name="allergens[]" value="' . e($k) . '"' . $chk(in_array($k, $it['allergens'] ?? [], true)) . '><span>' . e($n['nl']) . '</span></label>';
    $h .= '</div>';
    $dr = $it['allergens_draft'] ?? null;
    if ($dr && empty($it['allergens_checked']) && !empty($dr['check']))
        $h .= '<div class="al-draft"><p class="lbl">Voorstel van Operations, nog na te kijken op het etiket of recept:</p><ul>'
            . implode('', array_map(fn($c) => '<li>' . e($c) . '</li>', (array)($dr['check_nl'] ?? $dr['check']))) . '</ul></div>';
    $h .= '</fieldset><label class="chip chip-wide"><input type="checkbox" name="allergens_checked" value="1"' . $chk(!empty($it['allergens_checked'])) . '><span>Allergenen nagekeken door de keuken (toon ze op de website)</span></label>'
       . (empty($it['allergens_checked']) ? '<div class="row2"><div><label class="lbl" for="cn_' . e($it['id']) . '">Nagekeken door (naam)</label><input class="in" id="cn_' . e($it['id']) . '" name="checked_name" maxlength="60" autocomplete="name"></div>'
         . '<div><label class="chip chip-wide"><input type="checkbox" name="none_confirm" value="1"><span>Alleen als er niets is aangevinkt: ik bevestig dat dit gerecht geen van de 14 allergenen bevat</span></label></div></div>'
         : '<p class="quiet small">Nagekeken door ' . e(($it['allergens_checked_name'] ?? '') ?: ($it['allergens_checked_by'] ?? '?')) . (isset($it['allergens_checked_at']) ? ' op ' . e(date('d/m/Y H:i', strtotime($it['allergens_checked_at']))) : '') . '</p>')
       . '<div class="row-actions"><button class="btn btn-brass">Opslaan</button><a class="btn btn-line" href="' . e($action) . '">Annuleer</a></div></form>'
       . '<form method="post" action="' . e($action) . '" data-confirm="Dit gerecht definitief van de kaart halen?">' . csrf_field() . '<input type="hidden" name="act" value="menu_del"><input type="hidden" name="item" value="' . e($it['id']) . '"><button class="link danger">Gerecht verwijderen</button></form>'
       . '<div class="row-actions"><form method="post" action="' . e($action) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_move"><input type="hidden" name="dir" value="up"><input type="hidden" name="item" value="' . e($it['id']) . '"><button class="btn btn-sm btn-line">↑ Hoger</button></form>'
       . '<form method="post" action="' . e($action) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_move"><input type="hidden" name="dir" value="down"><input type="hidden" name="item" value="' . e($it['id']) . '"><button class="btn btn-sm btn-line">↓ Lager</button></form></div>';
    return $h;
}

/* ------------------------------------------------------------- staff "Kaart" tab */
function menu_staff_page()
{
    $q = trim((string)($_GET['q'] ?? '')); $al = (string)($_GET['al'] ?? '');
    echo '<h1 class="h">Kaart &amp; allergenen</h1><p class="quiet">Zoek een gerecht om te zien wat erin zit, of kies een allergeen om te zien wat een gast kan nemen. Een gerecht op op? Zet het op uitverkocht: website en online bestellen passen zich meteen aan.</p>';
    echo '<form method="get" class="filters" action="' . e(self_url('index.php')) . '"><input type="hidden" name="p" value="kaart"><label><span class="lbl">Gerecht</span><input class="in" name="q" value="' . e($q) . '" placeholder="bv. dragon"></label>'
       . '<label><span class="lbl">Gast is allergisch voor</span><select class="in" name="al"><option value="">–</option>';
    foreach (ALLERGENS as $k => $n) echo '<option value="' . e($k) . '"' . ($al === $k ? ' selected' : '') . '>' . e($n['nl']) . '</option>';
    echo '</select></label><button class="btn btn-line btn-sm">Toon</button></form>';
    if ($al !== '') echo '<p class="flash flash-warn">Groen = bevat geen ' . e(strtolower(ALLERGENS[$al]['nl'] ?? '')) . ' volgens de keuken. Grijs = nog niet nagekeken: vraag het in de keuken. Kruisbesmetting is altijd mogelijk.</p>';
    foreach (menu_data()['categories'] as $c) {
        $rows = '';
        foreach ($c['subs'] as $s) foreach ($s['items'] as $it) {
            $name = mt($it['name'], 'nl');
            if ($q !== '' && stripos($name . ' ' . mt($it['name'], 'en') . ' ' . mt($it['desc'], 'nl'), $q) === false) continue;
            $checked = !empty($it['allergens_checked']); $has = $checked ? allergen_names($it['allergens'] ?? [], 'nl') : [];
            $cls = ''; if ($al !== '') $cls = !$checked ? ' al-unknown' : (in_array($al, $it['allergens'] ?? [], true) ? ' al-yes' : ' al-no');
            $rows .= '<li class="' . trim($cls . (!empty($it['sold_out']) ? ' is-out' : '')) . '"><div><strong>' . e($name) . '</strong><span>' . e(mt($it['desc'], 'nl')) . '</span><span class="small">'
                . ($checked ? ($has ? 'Allergenen: ' . e(implode(', ', $has)) : 'Geen van de 14 allergenen') : '<em>Allergenen nog niet nagekeken</em>') . '</span></div>'
                . '<form method="post" action="' . e(self_url('index.php', 'kaart', ['q' => $q, 'al' => $al])) . '">' . csrf_field() . '<input type="hidden" name="act" value="menu_soldout"><input type="hidden" name="item" value="' . e($it['id']) . '"><input type="hidden" name="on" value="' . (empty($it['sold_out']) ? '1' : '') . '"><button class="btn btn-sm ' . (empty($it['sold_out']) ? 'btn-line' : 'btn-brass') . '">' . (empty($it['sold_out']) ? 'Op = op' : 'Terug beschikbaar') . '</button></form></li>';
        }
        if ($rows !== '') echo '<section class="card"><h2 class="h2">' . e(mt($c['name'], 'nl')) . '</h2><ul class="shifts">' . $rows . '</ul></section>';
    }
}


/**
 * Admin → Menu → "Allergenen nakijken": every unchecked dish on one page with the draft allergens and
 * what to check. The kitchen ticks each dish it verified; nothing is ticked in advance.
 */
function menu_allergen_review(array $m, callable $url)
{
    echo '<p><a class="btn-text" href="' . e($url()) . '">← Terug naar het menu</a></p>'
       . '<h2 class="h2">Allergenen nakijken</h2>'
       . '<p class="quiet">Per gerecht: kijk de allergenen na op het etiket en het recept. Klopt het, vink dan “klopt” aan. Klopt het niet, open het gerecht met “Aanpassen”. '
       . 'Gerechten met een lege lijst of met punten “na te kijken” kan je hier niet in één keer bevestigen: open ze met “Aanpassen”. '
       . 'Wat je aanvinkt verschijnt meteen op de website, met de naam van wie het nakeek en het uur in het logboek.</p>'
       . '<form method="post" action="' . e($url(['al' => '1'])) . '" class="al-review">' . csrf_field() . '<input type="hidden" name="act" value="menu_al_confirm">';
    $left = 0;
    foreach ($m['categories'] as $c) {
        $rows = '';
        foreach ($c['subs'] as $sb) foreach ($sb['items'] as $it) {
            if (!empty($it['allergens_checked'])) continue;
            $left++;
            $names = allergen_names($it['allergens'] ?? [], 'nl');
            $notes = (array)($it['allergens_draft']['check_nl'] ?? $it['allergens_draft']['check'] ?? []);
            $bulk = menu_al_bulk_ok($it);
            $rows .= '<div class="al-row' . ($bulk ? '' : ' al-solo') . '">'
                . ($bulk ? '<label class="chip"><input type="checkbox" name="ok[]" value="' . e($it['id']) . '"><span>Klopt</span></label>'
                         : '<span class="status st-open" title="Eerst het etiket of recept nakijken, dan apart bevestigen">' . (!($it['allergens'] ?? []) ? 'Leeg: apart' : 'Na te kijken') . '</span>')
                . '<div><strong>' . e(mt($it['name'], 'nl')) . '</strong> <span class="quiet small">' . e(mt($it['desc'] ?? '', 'nl')) . '</span>'
                . '<p class="al-list">' . ($names ? e(implode(' · ', $names)) : '<em>Geen allergenen ingevuld. Niet automatisch “allergeenvrij”: open het gerecht en bevestig apart.</em>') . '</p>'
                . ($notes ? '<ul class="al-notes">' . implode('', array_map(fn($n) => '<li>' . e($n) . '</li>', $notes)) . '</ul>' : '')
                . '</div><a class="btn btn-sm btn-line" href="' . e($url(['edit' => $it['id']])) . '">Aanpassen</a></div>';
        }
        if ($rows) echo '<h3 class="h3">' . e(mt($c['name'], 'nl')) . '</h3>' . $rows;
    }
    if (!$left) { echo '<p class="flash">Alle gerechten zijn nagekeken. Online bestellen kan aan zodra e-mail werkt (zie TODO).</p></form>'; return; }
    echo '<div class="al-submit"><span class="quiet">' . $left . ' gerechten nog na te kijken</span>'
       . '<label class="al-name"><span class="lbl">Nagekeken door</span><input class="in" name="checked_name" maxlength="60" required autocomplete="name" placeholder="naam"></label>'
       . '<button class="btn btn-brass">Aangevinkte gerechten bevestigen</button></div></form>';
}

/** Only dishes with at least one allergen and no open label/recipe checks may be confirmed in bulk (QA PR3-1). */
function menu_al_bulk_ok(array $it)
{
    return !empty($it['allergens']) && empty($it['allergens_draft']['check']);
}
