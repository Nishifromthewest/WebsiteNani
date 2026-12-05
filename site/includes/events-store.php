<?php
/**
 * events-store.php — group & event requests from the website (events.php), handled in Admin → Events.
 * Stored in data/events.json (blocked from the web).
 */
require_once __DIR__ . '/paths.php';
const EVENTS_FILE = NANI_DATA . '/events.json';
const EVENT_TYPES = ['group' => ['en' => 'Group dinner', 'nl' => 'Groepsdiner', 'fr' => 'Dîner de groupe'],
                     'private' => ['en' => 'Private evening', 'nl' => 'Privé-avond', 'fr' => 'Soirée privée'],
                     'catering' => ['en' => 'Catering & sushi boats', 'nl' => 'Catering & sushiboten', 'fr' => 'Traiteur & bateaux de sushis'],
                     'other' => ['en' => 'Something else', 'nl' => 'Iets anders', 'fr' => 'Autre chose']];
const EVENT_STATUS = ['new' => 'Nieuw', 'talk' => 'In gesprek', 'ok' => 'Bevestigd', 'no' => 'Afgezegd'];

function events_all()
{
    $d = json_decode((string)@file_get_contents(EVENTS_FILE), true);
    $d = is_array($d) ? $d : [];
    usort($d, fn($a, $b) => strcmp($b['created'], $a['created']));
    return $d;
}
function events_update(callable $fn)
{
    $dir = dirname(EVENTS_FILE);
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    if (!is_file($dir . '/.htaccess')) file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    $h = fopen(EVENTS_FILE, 'c+'); flock($h, LOCK_EX);
    $d = json_decode(stream_get_contents($h), true); if (!is_array($d)) $d = [];
    $d = $fn($d);
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode(array_values($d), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    flock($h, LOCK_UN); fclose($h);
}
/** Max 4 requests per IP per hour. */
function events_rate_ok($record = false)
{
    $f = dirname(EVENTS_FILE) . '/events-rate.json';
    $d = json_decode((string)@file_get_contents($f), true) ?: [];
    $ip = $_SERVER['REMOTE_ADDR'] ?? ''; $now = time();
    foreach ($d as $k => $ts) $d[$k] = array_values(array_filter($ts, fn($t) => $now - $t < 3600));
    if ($record) { $d[$ip][] = $now; @file_put_contents($f, json_encode($d), LOCK_EX); }
    return count($d[$ip] ?? []) < 4;
}
