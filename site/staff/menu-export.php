<?php
/**
 * staff/menu-export.php — the website menu as JSON in TableFlow's item shape, so the website menu
 * (Admin → Menu) can be the single source for both systems (QA recommendation).
 *
 *   GET /staff/menu-export.php?key=<cron_key>     (or while signed in as admin)
 *
 * Mapping (same as Operations' TableFlow import, 5 Dec 2026):
 *   station: sushi categories → sushi, small plates/soup/tempura/grill → kitchen, drinks → bar
 *   course:  0 drinks, 1 small plates/soup/tempura, 2 sushi and grill
 *   vat:     alcohol / soft for drinks by sub-category, food for the rest. The RATES live in TableFlow
 *            and must be confirmed with the accountant (Acufin). Not tax advice.
 * Prices in cents. Read-only: nothing here changes the menu.
 */
require __DIR__ . '/includes/core.php';
require_once dirname(__DIR__) . '/includes/menu.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

staff_session();
$isAdmin = (current_user()['role'] ?? '') === 'admin';
if (!$isAdmin && !hash_equals(STAFF['cron_key'], (string)($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }

const TF_STATION = ['nigiri' => 'sushi', 'hosomaki' => 'sushi', 'uramaki' => 'sushi', 'futomaki' => 'sushi', 'chef' => 'sushi', 'share' => 'sushi', 'drinks' => 'bar'];
const TF_COURSE  = ['drinks' => 0, 'small' => 1, 'soup' => 1, 'tempura' => 1];
const TF_SOFT_SUBS = ['Made in-house, iced', 'Mocktails', 'Tonic', 'Soft drinks'];

$m = menu_data(); $cats = []; $items = [];
foreach ($m['categories'] as $c) {
    $cats[] = ['id' => $c['id'], 'name' => mt($c['name'], 'en'), 'nameNl' => mt($c['name'], 'nl')];
    foreach ($c['subs'] as $s) foreach ($s['items'] as $it) {
        $sub = mt($s['name'], 'en');
        $row = [
            'id' => $it['id'], 'cat' => $c['id'], 'name' => mt($it['name'], 'en'), 'nameNl' => mt($it['name'], 'nl'),
            'price' => (int)round((float)$it['price'] * 100),
            'vat' => $c['id'] === 'drinks' ? (in_array($sub, TF_SOFT_SUBS, true) ? 'soft' : 'alcohol') : 'food',
            'station' => TF_STATION[$c['id']] ?? 'kitchen',
            'course' => TF_COURSE[$c['id']] ?? 2,
        ];
        if ($sub !== '') $row['sub'] = $sub;
        if (($d = mt($it['desc'] ?? '', 'en')) !== '') $row['desc'] = $d;
        $row += ['allergens' => array_values($it['allergens'] ?? []), 'allergensChecked' => !empty($it['allergens_checked']),
                 'diet' => array_values($it['diet'] ?? []), 'online' => !isset($it['online']) || (bool)$it['online'], 'soldOut' => !empty($it['sold_out'])];
        $items[] = $row;
    }
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['source' => 'naniantwerp.be', 'generated' => date('c'), 'menuUpdated' => $m['updated'] ?? null, 'categories' => $cats, 'items' => $items],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
