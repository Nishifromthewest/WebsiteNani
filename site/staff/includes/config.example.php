<?php
/**
 * config.php — staff platform settings that live in a file (the rest is set in the admin screen).
 */
const STAFF = [
    // One-time code to create the admin password the first time /staff is opened.
    // Once the admin password exists this code does nothing. Change it if you like.
    'setup_code'   => 'CHANGE-ME',

    // The team. Keys are the login ids (lowercase, no spaces). Add people later in Admin → Personeel.
    'seed_users'   => ['olivier' => 'Olivier', 'nicole' => 'Nicole', 'hajar' => 'Hajar', 'mie' => 'Mie'],

    // Where staff can work. Shown when clocking in and on shifts.
    'areas'        => ['zaal' => 'Zaal', 'keuken' => 'Keuken', 'bar' => 'Bar', 'isshin' => 'ISSHIN'],

    // Only set this to true if the site sits behind Cloudflare or another proxy that sends the visitor IP
    // in a header. Leave false otherwise: the header can be faked.
    'trust_proxy_header' => false,

    // Session length for staff and admin (hours).
    'session_hours' => 12,

    // Secret for the weekly report URL: /staff/cron.php?key=… (for a cron job at your host). Change it if it ever leaks.
    'cron_key' => 'CHANGE-ME-random-32-chars',

    // Staff can give a claimed shift back until this many hours before it starts.
    'release_hours' => 24,

    // A clock-in older than this without a clock-out is flagged as "vergeten uit te klokken".
    'max_shift_hours' => 14,
];
