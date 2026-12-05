<?php
/**
 * POST /staff/api/tableflow-status.php  {"externalId":"ORD-…","status":"accepted|ready|done|cancelled"}
 * (Authorization: Bearer <pull_key>) → {"ok":true,"status":…,"changed":bool}. Idempotent.
 * "done" on a takeaway sends the Google review thank-you mail once, exactly as the website kitchen screen does.
 */
require dirname(__DIR__) . '/includes/tableflow.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') tf_json(405, ['error' => 'method not allowed']);
tf_auth();
$in = json_decode((string)file_get_contents('php://input'), true);
$id = (string)($in['externalId'] ?? $in['id'] ?? ''); $st = (string)($in['status'] ?? '');
if (!in_array($st, ['accepted', 'ready', 'done', 'cancelled'], true)) tf_json(422, ['error' => 'unknown status']);
$o = null; foreach (orders_all() as $x) if ($x['id'] === $id) { $o = $x; break; }
if (!$o) tf_json(404, ['error' => 'unknown order']);
require_once dirname(__DIR__) . '/includes/mod-kitchen.php';
$changed = kitchen_apply_status($o, $st, 'tableflow');
tf_json(200, ['ok' => true, 'status' => $st, 'changed' => $changed]);
