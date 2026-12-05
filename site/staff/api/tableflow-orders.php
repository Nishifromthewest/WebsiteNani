<?php
/**
 * GET /staff/api/tableflow-orders.php?since=<cursor>   (Authorization: Bearer <pull_key>)
 * → {"orders":[…oldest first, max 50…], "cursor":"o:<n>"}. Cursor = number of orders already delivered
 * (orders are never removed from orders.jsonl, so it stays valid). Without "since" it starts at the beginning.
 */
require dirname(__DIR__) . '/includes/tableflow.php';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') tf_json(405, ['error' => 'method not allowed']);
tf_auth();
$since = preg_match('/^o:(\d{1,9})$/', (string)($_GET['since'] ?? ''), $m) ? (int)$m[1] : 0;
$all = array_reverse(orders_all());          // oldest first
$batch = array_slice($all, $since, 50);
tf_json(200, ['orders' => array_map('tf_order', $batch), 'cursor' => 'o:' . ($since + count($batch))]);
