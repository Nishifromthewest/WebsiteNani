<?php
/**
 * orders-store.php — online orders are saved here before anything else, so an order is never lost
 * when an e-mail fails. Append-only, like the staff clock:
 *   data/orders.jsonl   {"kind":"order", ...order}   then   {"kind":"status","id":..,"status":..,"by":..,"at":..}
 * Statuses: new → accepted → ready → done   (or cancelled)
 */
require_once __DIR__ . '/paths.php';
const ORDERS_FILE = NANI_DATA . '/orders.jsonl';
const ORDER_STATUSES = ['new' => 'Nieuw', 'accepted' => 'Aanvaard', 'ready' => 'Klaar', 'done' => 'Afgehaald', 'cancelled' => 'Geannuleerd'];

function orders_append(array $row)
{
    $dir = dirname(ORDERS_FILE);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    if (!is_file($dir . '/.htaccess')) file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    $row['logged'] = date('c');
    $lk = nani_lock(ORDERS_FILE);
    $ok = file_put_contents(ORDERS_FILE, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX) !== false;
    nani_unlock($lk);
    return $ok;
}
function orders_mark_printed($id, $by) { return orders_append(['kind' => 'print', 'id' => $id, 'by' => $by, 'at' => date('c')]); }
function orders_save_new(array $o) { return orders_append(['kind' => 'order'] + $o); }
function orders_set_status($id, $status, $by)
{
    if (!isset(ORDER_STATUSES[$status])) return false;
    return orders_append(['kind' => 'status', 'id' => $id, 'status' => $status, 'by' => $by, 'at' => date('c')]);
}
/** All orders, newest first, each with 'status' and 'history'. */
function orders_all()
{
    if (!is_file(ORDERS_FILE)) return [];
    $h = fopen(ORDERS_FILE, 'r'); flock($h, LOCK_SH);
    $orders = [];
    while (($line = fgets($h)) !== false) {
        $r = json_decode($line, true); if (!is_array($r)) continue;
        if ($r['kind'] === 'order') { $r['status'] = 'new'; $r['history'] = [['status' => 'new', 'at' => $r['logged'], 'by' => 'website']]; $orders[$r['id']] = $r; }
        elseif ($r['kind'] === 'status' && isset($orders[$r['id']])) { $orders[$r['id']]['status'] = $r['status']; $orders[$r['id']]['history'][] = $r; }
        elseif ($r['kind'] === 'print' && isset($orders[$r['id']])) { $orders[$r['id']]['printed'][] = $r; }
        elseif ($r['kind'] === 'review' && isset($orders[$r['id']])) { $orders[$r['id']]['review_sent'] = $r['at']; }
    }
    flock($h, LOCK_UN); fclose($h);
    return array_reverse(array_values($orders));
}
