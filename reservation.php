<?php
// Reservations are handled by Zenchef. Old links to /reservation are forwarded there.
require __DIR__ . '/includes/site.php';
header('Location: ' . RESERVATION_URL, true, 302);
exit;
