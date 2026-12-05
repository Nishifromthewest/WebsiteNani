<?php
/**
 * menu.php — the menu store. One source for the Menu page, Takeaway page, online ordering,
 * the staff allergen list and the admin Menu editor.
 *
 *   data/menu.json          the live menu, edited in Admin → Menu (created on first save)
 *   includes/menu-seed.json the starting menu (brandbook English + Dutch, current prices)
 *   data/menu-history/      a copy of the menu before every save, so a change can be undone by hand
 *
 * Item: id (never change: orders refer to it), name{en,nl}, desc{en,nl}, price, diet[veg,spicy],
 *       tags[house,new], allergens[], allergens_checked, sold_out, online
 */

require_once __DIR__ . '/paths.php';
const MENU_STORE = NANI_DATA . '/menu.json';
const MENU_SEED  = __DIR__ . '/menu-seed.json';

// The 14 allergens that must be declared in the EU / Belgium.
const ALLERGENS = [
    'gluten'      => ['en' => 'Gluten', 'nl' => 'Gluten', 'fr' => 'Gluten'],
    'crustaceans' => ['en' => 'Crustaceans', 'nl' => 'Schaaldieren', 'fr' => 'Crustacés'],
    'egg'         => ['en' => 'Egg', 'nl' => 'Ei', 'fr' => 'Œuf'],
    'fish'        => ['en' => 'Fish', 'nl' => 'Vis', 'fr' => 'Poisson'],
    'peanuts'     => ['en' => 'Peanuts', 'nl' => 'Pinda', 'fr' => 'Arachides'],
    'soy'         => ['en' => 'Soy', 'nl' => 'Soja', 'fr' => 'Soja'],
    'milk'        => ['en' => 'Milk', 'nl' => 'Melk', 'fr' => 'Lait'],
    'nuts'        => ['en' => 'Tree nuts', 'nl' => 'Noten', 'fr' => 'Fruits à coque'],
    'celery'      => ['en' => 'Celery', 'nl' => 'Selder', 'fr' => 'Céleri'],
    'mustard'     => ['en' => 'Mustard', 'nl' => 'Mosterd', 'fr' => 'Moutarde'],
    'sesame'      => ['en' => 'Sesame', 'nl' => 'Sesam', 'fr' => 'Sésame'],
    'sulphites'   => ['en' => 'Sulphites', 'nl' => 'Sulfiet', 'fr' => 'Sulfites'],
    'lupin'       => ['en' => 'Lupin', 'nl' => 'Lupine', 'fr' => 'Lupin'],
    'molluscs'    => ['en' => 'Molluscs', 'nl' => 'Weekdieren', 'fr' => 'Mollusques'],
];

function menu_data()
{
    static $m = null;
    if ($m !== null) return $m;
    $f = is_file(MENU_STORE) ? MENU_STORE : MENU_SEED;
    $m = json_decode((string)@file_get_contents($f), true);
    if (!is_array($m) || empty($m['categories'])) $m = json_decode((string)file_get_contents(MENU_SEED), true);
    return $m;
}

/** Save the whole menu (keeps a dated copy of the previous version). */
function menu_save(array $m)
{
    $dir = dirname(MENU_STORE);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    if (!is_file($dir . '/.htaccess')) file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    if (is_file(MENU_STORE)) {
        if (!is_dir($dir . '/menu-history')) mkdir($dir . '/menu-history', 0750, true);
        copy(MENU_STORE, $dir . '/menu-history/menu-' . date('Ymd-His') . '.json');
        $old = glob($dir . '/menu-history/menu-*.json'); sort($old);
        foreach (array_slice($old, 0, max(0, count($old) - 60)) as $f) @unlink($f);   // keep the last 60
    }
    $m['updated'] = date('c');
    $tmp = MENU_STORE . '.tmp';
    file_put_contents($tmp, json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    rename($tmp, MENU_STORE);
}

/** Text in the visitor's language: French falls back to English, then Dutch. */
function mt($arr, $lang = null)
{
    if (!is_array($arr)) return (string)$arr;
    $lang = $lang ?? (defined('LANG') ? LANG : 'en');
    foreach ([$lang, 'en', 'nl'] as $l) if (trim((string)($arr[$l] ?? '')) !== '') return $arr[$l];
    return '';
}

/** Every item with its category and sub-category, keyed by id. */
function menu_items()
{
    $out = [];
    foreach (menu_data()['categories'] as $ci => $c) foreach ($c['subs'] as $si => $s) foreach ($s['items'] as $ii => $it)
        $out[$it['id']] = $it + ['_cat' => $c, '_sub' => $s, '_pos' => [$ci, $si, $ii]];
    return $out;
}

function allergen_names(array $keys, $lang = null)
{
    $lang = $lang ?? (defined('LANG') ? LANG : 'en');
    return array_values(array_filter(array_map(fn($k) => ALLERGENS[$k][$lang] ?? ALLERGENS[$k]['en'] ?? null, $keys)));
}

/** The menu in the shape the site templates use (one language). */
function menu_legacy($lang = null)
{
    $out = [];
    foreach (menu_data()['categories'] as $c) {
        $cat = ['name' => mt($c['name'], $lang), 'description' => mt($c['desc'], $lang), 'kanji' => $c['kanji'] ?? '', 'id' => $c['id'] ?? '', 'subs' => []];
        foreach ($c['subs'] as $s) {
            $sub = ['name' => mt($s['name'], $lang), 'description' => mt($s['desc'], $lang), 'items' => []];
            foreach ($s['items'] as $it) $sub['items'][] = [
                'id' => $it['id'], 'name' => mt($it['name'], $lang), 'desc' => mt($it['desc'], $lang), 'price' => $it['price'],
                'icons' => $it['diet'] ?? [], 'tags' => $it['tags'] ?? [],
                'allergen_keys' => !empty($it['allergens_checked']) ? ($it['allergens'] ?? []) : null,
                'sold_out' => !empty($it['sold_out']), 'online' => !isset($it['online']) || $it['online'],
                'image' => $it['image'] ?? '',
            ];
            $cat['subs'][] = $sub;
        }
        $out[] = $cat;
    }
    return $out;
}
