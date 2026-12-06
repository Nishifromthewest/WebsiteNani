<?php
/**
 * tableflow.php — shared code for the TableFlow integration endpoints (staff/api/tableflow-*.php).
 * Agreed with the TableFlow team on 5 Dec 2026: TableFlow pulls web orders and pushes status back.
 * Data minimisation: only the guest's first name leaves the website (no phone, e-mail or address).
 */
require_once dirname(__DIR__, 2) . '/includes/paths.php';
require_once dirname(__DIR__, 2) . '/includes/site.php';
require_once dirname(__DIR__, 2) . '/includes/orders-store.php';
if (is_file(__DIR__ . '/tableflow-config.php')) require_once __DIR__ . '/tableflow-config.php';

function tf_json($code, array $body)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Bearer token check. 404 when the integration is off, 401 on a wrong key. */
function tf_auth()
{
    $key = defined('TABLEFLOW') ? (string)(TABLEFLOW['pull_key'] ?? '') : '';
    if (strlen($key) < 20) tf_json(404, ['error' => 'not found']);
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($h === '' && function_exists('getallheaders')) foreach (getallheaders() as $k => $v) if (strtolower($k) === 'authorization') $h = $v;
    $tok = preg_match('/^Bearer\s+(\S+)$/i', trim($h), $m) ? $m[1] : '';
    if ($tok === '' || !hash_equals($key, $tok)) { usleep(300000); tf_json(401, ['error' => 'unauthorized']); }
}

/** Website order → the generic TableFlow online-order shape (amounts in cents). */
function tf_order(array $o)
{
    $created = strtotime($o['logged'] ?? $o['datetime'] ?? 'now');
    $ready = strtotime(date('Y-m-d', $created) . ' ' . ($o['ready_time'] ?? date('H:i', $created)));
    if ($ready < $created - 3600) $ready += 86400;   // ready time after midnight
    $first = trim(explode(' ', trim((string)($o['name'] ?? '')))[0] ?? '');
    $note = implode(' · ', array_filter([($o['spicy_label'] ?? '') !== '' ? 'Pikant: ' . $o['spicy_label'] : '', trim((string)($o['instructions'] ?? ''))]));
    $lines = [];
    foreach ($o['items'] ?? [] as $l) $lines[] = ['itemId' => (string)$l['key'], 'name' => (string)($l['kitchen_name'] ?? $l['name']), 'qty' => (int)$l['qty'], 'unitPrice' => (int)round((float)$l['price'] * 100)];
    return [
        'source' => 'web', 'externalId' => $o['id'], 'createdAt' => date('c', $created),
        'type' => $o['order_type'] === 'delivery' ? 'delivery' : 'takeaway',
        'customer' => ['name' => $first === '(gewist)' ? '' : $first],
        'readyAt' => date('c', $ready), 'note' => $note, 'lines' => $lines,
        'total' => (int)round((float)($o['total'] ?? 0) * 100), 'status' => $o['status'] ?? 'new',
    ];
}
