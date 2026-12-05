<?php
// Local testing only (php -S). Mimics the .htaccess rules: /menu, /nl, /nl/menu.
// Not needed on the real web host.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#(^|/)(includes|staff/data)(/|$)#', $uri) || preg_match('#^/data(/|$)#', $uri)) { http_response_code(403); exit('Forbidden'); }
// Local mail check: http://localhost:8000/__maildiag (only here, never on the web host)
if ($uri === '/__maildiag' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    header('Content-Type: text/plain; charset=utf-8');
    require __DIR__ . '/includes/mail-config.php';
    echo "PHP " . PHP_VERSION . " · " . PHP_OS_FAMILY . "\nphp.ini: " . (php_ini_loaded_file() ?: 'geen') . "\nextension_dir: " . ini_get('extension_dir') . "\n";
    foreach (['curl', 'openssl', 'mbstring', 'json'] as $x) echo "$x: " . (extension_loaded($x) ? 'aan' : 'UIT') . "\n";
    echo "token ingevuld: " . (MAIL['postmark_token'] !== '' ? 'ja' : 'NEE') . "\nafzender: " . MAIL['sender_email'] . "\n";
    if (is_file(__DIR__ . '/includes/smtp-config.php')) require __DIR__ . '/includes/smtp-config.php';
    echo "Eigen mailprovider (smtp-config.php): " . (defined('SMTP') && trim(SMTP['pass']) !== '' ? 'INGESTELD — de site verstuurt via ' . SMTP['host'] . ' als ' . (SMTP['from_email'] ?? SMTP['user']) : 'niet ingesteld — de site gebruikt Postmark') . "\n\n";
    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.postmarkapp.com/server');
        $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Accept: application/json', 'X-Postmark-Server-Token: ' . MAIL['postmark_token']], CURLOPT_TIMEOUT => 10];
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) $o[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        curl_setopt_array($ch, $o); $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
        $j = json_decode((string)$r, true);
        echo "Postmark-verbinding: HTTP $c " . ($e ? "($e)" : '') . "\n" . ($c == 200 ? 'server: ' . ($j['Name'] ?? '?') . ' · bezorgmodus: ' . ($j['DeliveryType'] ?? '?') . "\n" : 'antwoord: ' . ($j['Message'] ?? substr((string)$r, 0, 200)) . "\n");
        // Details of the last mail this site sent (by its Postmark MessageID from data/mail-log.jsonl)
        $lid = '';
        if (is_file(__DIR__ . '/data/mail-log.jsonl')) foreach (file(__DIR__ . '/data/mail-log.jsonl') as $l) { $x = json_decode($l, true); if (!empty($x['postmark']['MessageID'])) $lid = $x['postmark']['MessageID']; }
        if ($lid) {
            $ch = curl_init('https://api.postmarkapp.com/messages/outbound/' . rawurlencode($lid) . '/details');
            curl_setopt_array($ch, $o); $r = curl_exec($ch); $c2 = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            $d = json_decode((string)$r, true);
            echo "\nLaatste mail ($lid): HTTP $c2 · status " . ($d['Status'] ?? '?') . ' · stream ' . ($d['MessageStream'] ?? '?') . "\n";
            foreach (($d['MessageEvents'] ?? []) as $ev) echo '  - ' . ($ev['ReceivedAt'] ?? '') . ' ' . ($ev['Type'] ?? '') . ' ' . json_encode($ev['Details'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
            if (!isset($d['Status'])) echo '  ' . substr((string)$r, 0, 300) . "\n";
        }
        // NANI-related mails only (read-only): the restaurant address and the last order e-mails
        $who = MAIL['order_notify'];
        if (is_file(__DIR__ . '/data/orders.jsonl')) foreach (array_slice(file(__DIR__ . '/data/orders.jsonl'), -5) as $l) { $x = json_decode($l, true); if (!empty($x['email'])) $who[] = $x['email']; }
        echo "\nMails van vandaag volgens Postmark (alleen NANI-adressen):\n"; $n = 0;
        foreach (array_unique($who) as $em) {
            $ch = curl_init('https://api.postmarkapp.com/messages/outbound?count=5&offset=0&recipient=' . rawurlencode($em) . '');
            curl_setopt_array($ch, $o); $r = curl_exec($ch); curl_close($ch);
            foreach ((json_decode((string)$r, true)['Messages'] ?? []) as $m) { $n++; echo '- ' . ($m['ReceivedAt'] ?? '') . ' · ' . $em . ' · ' . ($m['Subject'] ?? '') . ' · ' . ($m['Status'] ?? '?') . "\n"; }
        }
        if (!$n) echo "(geen)\n";
    } else echo "Postmark-verbinding: niet getest (curl staat uit)\n";
    $log = __DIR__ . '/data/mail-log.jsonl';
    echo "\nLaatste verzendpogingen:\n" . (is_file($log) ? implode('', array_slice(file($log), -5)) : "(geen)\n");
    return true;
}
if ($uri !== '/' && is_dir(__DIR__ . $uri) && is_file(__DIR__ . rtrim($uri, '/') . '/index.php')) {
    $_SERVER['SCRIPT_FILENAME'] = __DIR__ . rtrim($uri, '/') . '/index.php'; chdir(dirname($_SERVER['SCRIPT_FILENAME']));
    require $_SERVER['SCRIPT_FILENAME']; return true;
}
if ($uri !== '/' && is_file(__DIR__ . $uri)) {
    if (substr($uri, -4) === '.php') { $_SERVER['SCRIPT_FILENAME'] = __DIR__ . $uri; chdir(dirname($_SERVER['SCRIPT_FILENAME'])); require __DIR__ . $uri; return true; }
    return false;
}
if (preg_match('#^/([a-z]{2})/([a-z0-9-]+)/?$#', $uri, $m)) { $_GET['lang'] = $m[1]; $f = $m[2] . '.php'; }
elseif (preg_match('#^/([a-z]{2})/?$#', $uri, $m)) { $_GET['lang'] = $m[1]; $f = 'index.php'; }
elseif (preg_match('#^/([a-z0-9-]+)/?$#', $uri, $m) && is_file(__DIR__ . "/{$m[1]}.php")) { $f = $m[1] . '.php'; }
elseif ($uri === '/' || $uri === '') { $f = 'index.php'; }
else { $f = '404.php'; }
if (!is_file(__DIR__ . "/$f")) { $f = '404.php'; }
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . "/$f";
require __DIR__ . "/$f";
