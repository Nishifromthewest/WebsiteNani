<?php
/**
 * tableflow-config.php — link between the website and a TableFlow kitchen screen (copy this file without
 * ".example" and fill it in; the real file is git-ignored). Leave a key empty to switch that part off
 * (the endpoint then answers 404).
 *
 * pull_key: TableFlow (on the kitchen PC, behind the restaurant router) fetches new web orders from
 *           /staff/api/tableflow-orders.php and sends status back to /staff/api/tableflow-status.php,
 *           with the header  Authorization: Bearer <pull_key>.  Use 40+ random characters.
 * webhook_url / webhook_key: optional push to a TableFlow that the website can reach (not NANI's setup).
 */
const TABLEFLOW = [
    'pull_key'    => '',
    'webhook_url' => '',
    'webhook_key' => '',
];
