<?php
require_once __DIR__ . '/paths.php';
/**
 * order-lib.php — the only server-side logic of the site: online ordering.
 * Orders are stored in data/orders.jsonl (kitchen screen + history) and e-mailed (via Postmark)
 * to the restaurant (MAIL['order_notify']); a confirmation goes to the customer.
 */
require_once __DIR__ . '/order-config.php';

function eur($n) { return '€' . number_format((float)$n, 2, '.', ','); }

/** All orderable dishes, keyed by id. Order label gets the size note when two dishes share a name. */
function order_items()
{
    static $items = null;
    if ($items !== null) return $items;
    $menu = require __DIR__ . '/menu-data.php';
    $names = [];
    foreach ($menu as $c) foreach ($c['subs'] as $s) foreach ($s['items'] as $i) $names[$c['name'] . '|' . $i['name']][] = 1;
    $items = [];
    foreach ($menu as $c) foreach ($c['subs'] as $s) foreach ($s['items'] as $i) {
        if (in_array($i['id'], ORDER_HIDDEN_ITEMS, true) || !empty($i['sold_out']) || (isset($i['online']) && !$i['online'])) continue;
        $price = trim((string)($i['discount'] ?? '')) !== '' ? $i['discount'] : $i['price'];
        if (trim((string)$price) === '') continue;
        $label = $i['name'];
        if (count($names[$c['name'] . '|' . $i['name']]) > 1 && !empty($i['desc2'])) $label .= ' (' . $i['desc2'] . ')';
        $items[$i['id']] = [
            'key' => $i['id'], 'name' => $label, 'price' => (float)$price,
            'cat' => $c['name'], 'sub' => $s['name'],
            'desc' => trim(($i['desc'] ?? '') . ' ' . ($i['desc2'] ?? '')),
            'image' => $i['image'] ?? '',
        ];
    }
    return $items;
}

/** Is online ordering possible right now? (enabled + inside today's opening hours) */
function ordering_open()
{
    $now = (int)date('Hi');
    $open = false;
    foreach (HOURS[strtolower(date('l'))] ?? [] as $s) {
        // last online order = closing time minus 'last_order_minutes' (the kitchen closes 30 min before closing)
        $last = (int)date('Hi', strtotime($s[1]) - 60 * (int)(ORDER['last_order_minutes'] ?? 0));
        if ($now >= (int)str_replace(':', '', $s[0]) && $now <= $last) { $open = true; break; }
    }
    if (order_test_host()) $open = true;   // test site: try ordering at any hour
    return ['enabled' => ORDER['enabled'], 'open_now' => $open, 'can_order' => ORDER['enabled'] && $open];
}

function order_coupon($code)
{
    $code = strtoupper(trim((string)$code));
    if ($code === '') return ['ok' => false, 'msg' => 'Enter a code'];
    if (!ORDER['discount_enabled']) return ['ok' => false, 'msg' => 'Discounts are not available'];
    foreach (ORDER['coupons'] as $c) {
        if (strtoupper($c['code']) !== $code) continue;
        if (!empty($c['start']) && time() < strtotime($c['start'] . ' 00:00:00')) return ['ok' => false, 'msg' => 'This code is not active yet.'];
        if (!empty($c['end'])   && time() > strtotime($c['end'] . ' 23:59:59'))   return ['ok' => false, 'msg' => 'This code has expired.'];
        return ['ok' => true, 'code' => $code, 'type' => $c['type'] === 'fixed' ? 'fixed' : 'percent', 'value' => (float)$c['value']];
    }
    return ['ok' => false, 'msg' => 'Invalid code.'];
}
function order_discount($coupon, $subtotal)
{
    if (empty($coupon['ok'])) return 0.0;
    if ($coupon['type'] === 'fixed') return min($coupon['value'], $subtotal);
    return min($subtotal, round($subtotal * $coupon['value'] / 100, 2));
}
function order_delivery_charge($postcode)
{
    $pc = strtolower(trim((string)$postcode));
    foreach (ORDER['delivery_rates'] as $code => $amount) if (strtolower(trim((string)$code)) === $pc) return (float)$amount;
    return ORDER['delivery_default'] === '' ? 0.0 : (float)ORDER['delivery_default'];
}

/** Simple per-IP limiter (a tiny file in the server's temp folder — not site data). */
function order_rate_ok($record = false)
{
    $f = rtrim(sys_get_temp_dir(), '/') . '/nani_order_rl_' . sha1(($_SERVER['REMOTE_ADDR'] ?? 'x') . '|nani');
    $now = time();
    $list = is_file($f) ? array_filter((array)json_decode((string)@file_get_contents($f), true), fn($t) => $t > $now - 600) : [];
    if ($record) { $list[] = $now; @file_put_contents($f, json_encode(array_values($list)), LOCK_EX); }
    return count($list) < ORDER['rate_limit'];
}

/**
 * Simple counters against abuse of the order form as a mail cannon (QA WEB-04).
 * $key: 'ip', 'email:<address>' or 'all'. Windows and limits come from ORDER (with safe defaults).
 */
function order_cap_ok($key, $limit, $window, $record = false)
{
    $f = rtrim(sys_get_temp_dir(), '/') . '/nani_order_cap_' . sha1(strtolower($key) . '|nani');
    $now = time();
    $list = is_file($f) ? array_filter((array)json_decode((string)@file_get_contents($f), true), fn($t) => $t > $now - $window) : [];
    if ($record) { $list[] = $now; @file_put_contents($f, json_encode(array_values($list)), LOCK_EX); }
    return count($list) < $limit;
}

/** One line in the mail log, under the same lock the retention clean-up uses. */
function mail_log_append($json)
{
    $f = NANI_DATA . '/mail-log.jsonl';
    $lk = nani_lock($f);
    @file_put_contents($f, $json . "\n", FILE_APPEND | LOCK_EX);
    nani_unlock($lk);
}

/** Load includes/mail-config.php; when it is missing (e.g. after a fresh Git deploy) use the example file,
 *  which has no keys: orders are still saved, only the e-mails fail until the real file is uploaded. */
function mail_config_load()
{
    if (defined('MAIL')) return;
    require_once is_file(__DIR__ . '/mail-config.php') ? __DIR__ . '/mail-config.php' : __DIR__ . '/mail-config.example.php';
}

/** Send one e-mail through Postmark. Returns true on success. */
function postmark_send($to, $subject, $text, $html, $replyTo = null)
{
    mail_config_load();
    $GLOBALS['postmark_error'] = '';
    $fail = function ($why) use ($to) {
        $GLOBALS['postmark_error'] = $why; error_log("Postmark send to $to failed: $why");
        // Keep the last failures in data/mail-log.jsonl (blocked from the web) so they can be checked later.
        mail_log_append(json_encode(['at' => date('c'), 'to' => $to, 'error' => $why, 'php' => PHP_VERSION, 'os' => PHP_OS_FAMILY, 'curl' => function_exists('curl_init'), 'openssl' => extension_loaded('openssl')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return false;
    };
    // NANI's own Gmail (includes/smtp-config.php) takes over from Postmark once its app password is filled in.
    if (is_file(__DIR__ . '/smtp-config.php')) require_once __DIR__ . '/smtp-config.php';
    if (defined('SMTP') && trim(SMTP['pass']) !== '') {
        [$ok, $why] = smtp_send($to, $subject, $text, $html, $replyTo ?: MAIL['reply_to']);
        if ($ok) { mail_log_append(json_encode(['at' => date('c'), 'to' => $to, 'ok' => true, 'via' => SMTP['host'], 'subject' => $subject], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); return true; }
        return $fail('SMTP (' . SMTP['host'] . '): ' . $why);
    }
    if (MAIL['postmark_token'] === '') return $fail('Geen Postmark-sleutel in includes/mail-config.php.');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return $fail('Ongeldig e-mailadres: ' . $to);
    $payload = [
        'From' => MAIL['sender_name'] . ' <' . MAIL['sender_email'] . '>',
        'To' => $to, 'Subject' => $subject, 'TextBody' => $text, 'HtmlBody' => $html,
        'MessageStream' => MAIL['message_stream'],
    ];
    $rt = $replyTo ?: MAIL['reply_to'];
    if ($rt && filter_var($rt, FILTER_VALIDATE_EMAIL)) $payload['ReplyTo'] = $rt;
    $endpoint = getenv('POSTMARK_ENDPOINT') ?: 'https://api.postmarkapp.com/email';   // env override only used for testing
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $headers = ['Accept: application/json', 'Content-Type: application/json', 'X-Postmark-Server-Token: ' . MAIL['postmark_token']];
    $res = ''; $code = 0; $err = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        $opt = [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 12, CURLOPT_CONNECTTIMEOUT => 5];
        // Windows PHP often has no CA bundle: use the Windows certificate store instead.
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) $opt[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        curl_setopt_array($ch, $opt);
        $res = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
    } elseif (str_starts_with($endpoint, 'http://') || extension_loaded('openssl')) {
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $body, 'timeout' => 12, 'ignore_errors' => true]]);
        $res = @file_get_contents($endpoint, false, $ctx);
        if (isset($http_response_header[0]) && preg_match('#\s(\d{3})\s#', $http_response_header[0] . ' ', $m)) $code = (int)$m[1];
        if ($res === false) $err = (error_get_last()['message'] ?? 'verbinding mislukt');
    } else {
        return $fail('PHP mist de extensies curl en openssl. Start de site lokaal met start-local.bat; op de hosting staan ze normaal aan.');
    }
    if ($code >= 200 && $code < 300) {
        mail_log_append(json_encode(['at' => date('c'), 'to' => $to, 'ok' => true, 'subject' => $subject, 'postmark' => json_decode((string)$res, true)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return true;
    }
    $pm = json_decode((string)$res, true);
    $why = $code ? 'Postmark antwoordde ' . $code . (isset($pm['Message']) ? ': ' . $pm['Message'] : '') : 'Geen verbinding met Postmark' . ($err ? ' (' . $err . ')' : '');
    return $fail($why);
}
/** Minimal SMTP client (SSL on 465 or STARTTLS on 587, AUTH LOGIN) for any mail provider. Returns [ok, reason]. */
function smtp_send($to, $subject, $text, $html, $replyTo = '')
{
    $from = SMTP['from_email'] ?? SMTP['user'];
    $secure = SMTP['secure'] ?? 'ssl';
    $host = preg_replace('#^[a-z]+://#', '', SMTP['host']);
    if (!extension_loaded('openssl')) return [false, 'openssl staat uit in PHP'];
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $scheme = getenv('SMTP_TEST_PLAIN') ? 'tcp' : ($secure === 'ssl' ? 'ssl' : 'tcp');   // env override only used for testing
    $fp = @stream_socket_client($scheme . '://' . $host . ':' . (int)SMTP['port'], $en, $es, 10, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return [false, "geen verbinding met $host:" . SMTP['port'] . " ($es)"];
    stream_set_timeout($fp, 15);
    $read = function () use ($fp) { $d = ''; while (($l = fgets($fp, 515)) !== false) { $d .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; } return $d; };
    $cmd = function ($c, $want) use ($fp, $read) { if ($c !== null) fwrite($fp, $c . "\r\n"); $r = $read(); return [(int)substr($r, 0, 3) === $want, trim($r)]; };
    $bye = function ($why) use ($fp) { fclose($fp); return [false, $why]; };
    $ehlo = 'EHLO ' . (preg_replace('/[^a-z0-9.-]/i', '', gethostname() ?: '') ?: 'localhost');
    foreach ([[null, 220], [$ehlo, 250]] as [$c, $want]) { [$ok, $r] = $cmd($c, $want); if (!$ok) return $bye($r); }
    if ($secure === 'starttls' && !getenv('SMTP_TEST_PLAIN')) {
        [$ok, $r] = $cmd('STARTTLS', 220); if (!$ok) return $bye('STARTTLS geweigerd: ' . $r);
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0))) return $bye('TLS mislukt');
        [$ok, $r] = $cmd($ehlo, 250); if (!$ok) return $bye($r);
    }
    $steps = [['AUTH LOGIN', 334, ''], [base64_encode(SMTP['user']), 334, ''], [base64_encode(str_replace(' ', '', SMTP['pass'])), 235, 'login geweigerd: '],
              ['MAIL FROM:<' . $from . '>', 250, 'afzender geweigerd: '], ['RCPT TO:<' . $to . '>', 250, 'ontvanger geweigerd: '], ['DATA', 354, '']];
    foreach ($steps as [$c, $want, $label]) { [$ok, $r] = $cmd($c, $want); if (!$ok) return $bye($label . $r); }
    $b = 'nani' . bin2hex(random_bytes(8));
    $enc = fn($s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
    $h = 'Date: ' . date('r') . "\r\n" . 'From: ' . $enc(SMTP['from_name'] ?? 'NANI') . ' <' . $from . ">\r\n" . 'To: <' . $to . ">\r\n"
       . ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? 'Reply-To: <' . $replyTo . ">\r\n" : '')
       . 'Subject: ' . $enc($subject) . "\r\n" . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($from, '@'), 1) . ">\r\n"
       . "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"\r\n\r\n";
    $body = "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
          . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--\r\n";
    fwrite($fp, $h . $body . ".\r\n");
    [$ok, $r] = $cmd(null, 250);
    $cmd('QUIT', 221); fclose($fp);
    return [$ok, $ok ? '' : $r];
}

function postmark_last_error() { return $GLOBALS['postmark_error'] ?? ''; }

/* ------------------------------------------------------------------------
 * E-mail templates (same design as the original CMS)
 * ---------------------------------------------------------------------- */
function mail_host() { return site_host() . BASE; }

function mail_detail_rows($detail)
{
    $rows = ''; $i = 0;
    foreach ($detail as $k => $v) {
        if ($v === '' || $v === null) continue;
        $bg = ($i++ % 2) ? '#ffffff' : '#f7f4ed';
        $rows .= '<tr><td style="padding:11px 18px;color:#7b8479;font-size:13px;background:' . $bg . '">' . e($k) . '</td>'
              . '<td style="padding:11px 18px;font-weight:700;font-size:14px;color:#1a1f1c;background:' . $bg . '">' . e($v) . '</td></tr>';
    }
    return $rows;
}

function mail_items_table($o)
{
    $primary = COLORS['primary']; $rows = ''; $i = 0;
    foreach ($o['items'] as $it) {
        $bg = ($i++ % 2) ? '#ffffff' : '#f7f4ed';
        $line = $it['cat'] . ($it['sub'] ? ' · ' . $it['sub'] : '');
        $rows .= '<tr><td style="padding:10px 16px;font-size:13px;color:#1a1f1c;background:' . $bg . '"><strong>' . e($it['name']) . '</strong><br><span style="color:#8a938b;font-size:11px">' . e($line) . '</span></td>'
              . '<td style="padding:10px 12px;font-size:13px;color:#1a1f1c;background:' . $bg . ';text-align:center;white-space:nowrap">' . eur($it['price']) . ' &times; ' . (int)$it['qty'] . '</td>'
              . '<td style="padding:10px 16px;font-size:13px;font-weight:700;color:#1a1f1c;background:' . $bg . ';text-align:right;white-space:nowrap">' . eur($it['price'] * $it['qty']) . '</td></tr>';
    }
    $r = fn($label, $val, $color = '#555') => '<tr><td colspan="2" style="padding:8px 16px;text-align:right;font-size:13px;color:' . $color . '">' . $label . '</td><td style="padding:8px 16px;text-align:right;font-size:13px;color:' . $color . ';white-space:nowrap">' . $val . '</td></tr>';
    $t = $r('Subtotal', eur($o['subtotal']));
    if ($o['discount_amount'] > 0) $t .= $r('Discount' . ($o['coupon'] ? ' (' . e($o['coupon']) . ')' : ''), '−' . eur($o['discount_amount']), '#c0392b');
    if ($o['delivery'] > 0) $t .= $r('Delivery', eur($o['delivery']));
    $t .= '<tr><td colspan="2" style="padding:12px 16px;text-align:right;font-size:15px;font-weight:800;color:' . $primary . ';border-top:2px solid #ece7da">TOTAL</td><td style="padding:12px 16px;text-align:right;font-size:15px;font-weight:800;color:' . $primary . ';border-top:2px solid #ece7da;white-space:nowrap">' . eur($o['total']) . '</td></tr>';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #ece7da;border-radius:12px;overflow:hidden">'
        . '<tr><td colspan="3" style="background:' . $primary . ';padding:11px 16px;color:#fff;font-size:13px;font-weight:700;letter-spacing:.04em;text-transform:uppercase">Order summary</td></tr>'
        . $rows . $t . '</table>';
}

/** Google review link: set in Admin → Wifi & instellingen, or SOCIAL['google_review'] in site.php. */
function review_link()
{
    $st = json_decode((string)@file_get_contents(NANI_STAFF_DATA . '/settings.json'), true) ?: [];
    $u = trim((string)($st['google_review'] ?? '')) ?: (SOCIAL['google_review'] ?? '');
    return preg_match('#^https://#', $u) ? $u : '';
}
/** The review ask, in the guest's language (NANI voice, no stars-for-discount). */
function mail_review_block($lang = 'en')
{
    $url = review_link(); if ($url === '') return '';
    $txt = ['en' => ['Liked it? A short Google review helps other people find the lanterns on Gentplaats.', 'Write a review'],
            'nl' => ['Was het lekker? Een korte Google-review helpt anderen de lampionnen op de Gentplaats te vinden.', 'Schrijf een review'],
            'fr' => ['C’était bon ? Un petit avis Google aide d’autres à trouver les lanternes de la Gentplaats.', 'Laisser un avis']][$lang] ?? null;
    $txt = $txt ?? ['Liked it? A short Google review helps other people find the lanterns on Gentplaats.', 'Write a review'];
    return '<tr><td style="padding:22px 36px 4px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#141210;border-radius:6px">'
         . '<tr><td style="padding:20px 22px"><div style="font-size:15px;line-height:1.55;color:#EDE4D3;margin-bottom:14px">' . e($txt[0]) . '</div>'
         . '<a href="' . e($url) . '" style="display:inline-block;background:#D9A55B;color:#141210;text-decoration:none;font-size:13px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;padding:11px 20px;border-radius:2px">' . e($txt[1]) . '</a></td></tr></table></td></tr>';
}

function mail_extras($lang = 'en')
{
    $host = mail_host(); $out = '';
    if (ORDER['email_review_buttons']) $out .= mail_review_block($lang);
    if (ORDER['email_social_icons'] && SOCIAL) {
        $icons = '';
        foreach (SOCIAL as $k => $u) {
            if (!is_file(dirname(__DIR__) . '/assets/social/' . $k . '.png')) continue;
            $icons .= '<a href="' . e($u) . '" style="text-decoration:none;display:inline-block;margin:0 5px"><img src="' . $host . '/assets/social/' . $k . '.png" alt="' . e($k) . '" width="38" height="38" style="width:38px;height:38px;border-radius:50%"></a>';
        }
        if ($icons) $out .= '<tr><td style="padding:14px 36px;text-align:center"><div style="font-size:12px;color:#9aa69d;text-transform:uppercase;letter-spacing:.1em;margin-bottom:10px">Follow us</div>' . $icons . '</td></tr>';
    }
    if (ORDER['email_cooking_lunch']) {
        $out .= '<tr><td style="padding:16px 36px 6px"><div style="border-top:1px solid #ece7da;padding-top:18px;text-align:center"><a href="https://cookinglunch.com" style="text-decoration:none">'
              . '<img src="' . $host . '/assets/img/cooking_lunch_logo.jpg" alt="Cooking Lunch" width="120" style="width:120px;height:auto;display:block;margin:0 auto 6px;border-radius:15px">'
              . '<span style="color:#9aa69d;font-size:12px">Powered by Cooking Lunch</span></a></div></td></tr>';
    }
    return $out;
}

function mail_wrap($title, $inner, $logoH = 56)
{
    $dark = COLORS['dark']; $logo = mail_host() . '/assets/img/email-logo.png';   // PNG: WebP does not show in Outlook
    return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#EDE4D3;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EDE4D3;padding:28px 0;font-family:Arial,Helvetica,sans-serif"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 10px 40px rgba(0,0,0,.08)">'
        . '<tr><td style="background:' . $dark . ';padding:30px 24px;text-align:center"><img src="' . $logo . '" alt="' . e(SITE['name']) . '" height="' . $logoH . '" style="height:' . $logoH . 'px;width:auto;margin:0 auto"></td></tr>'
        . '<tr><td style="height:4px;background:' . COLORS['secondary'] . ';font-size:0;line-height:0">&nbsp;</td></tr>'
        . '<tr><td style="padding:30px 36px 6px"><h1 style="margin:0 0 6px;font-size:22px;color:' . $dark . '">' . $title . '</h1></td></tr>'
        . $inner . '</table></td></tr></table></body></html>';
}

function mail_details_block($rows)
{
    return $rows ? '<tr><td style="padding:10px 36px 8px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #ece7da;border-radius:12px;overflow:hidden">'
        . '<tr><td colspan="2" style="background:' . COLORS['primary'] . ';padding:12px 18px;color:#fff;font-size:13px;font-weight:700;letter-spacing:.04em;text-transform:uppercase">Order details</td></tr>'
        . $rows . '</table></td></tr>' : '';
}

function order_address($o) { return trim($o['address1'] . ' ' . $o['address2'] . ' ' . $o['postcode']); }
function order_intro($o) { return strtr(ORDER['email_body'], ['{name}' => $o['name'], '{ready_time}' => $o['ready_time'], '{restaurant}' => SITE['name'], '{order_id}' => $o['id']]); }

/** Customer confirmation: [subject, text, html] */
function order_customer_email($o)
{
    $rows = mail_detail_rows(['Order number' => $o['id'], 'Order type' => $o['order_type_label'], 'Ready by' => $o['ready_time'], 'Phone' => $o['phone'],
        'Spicy level' => $o['spicy_label'], 'Address' => order_address($o), 'Notes' => $o['instructions']]);
    $html = mail_wrap('Order Confirmed',
        '<tr><td style="padding:0 36px 10px"><p style="margin:0 0 18px;font-size:15px;line-height:1.65;color:#444">' . nl2br(e(order_intro($o))) . '</p></td></tr>'
        . mail_details_block($rows)
        . '<tr><td style="padding:14px 36px 8px">' . mail_items_table($o) . '</td></tr>'
        . mail_extras($o['lang'] ?? (defined('LANG') ? LANG : 'en'))
        . '<tr><td style="padding:18px 36px 30px;text-align:center;color:#9aa69d;font-size:12px;line-height:1.6">' . e(SITE['name']) . ' &middot; ' . e(SITE['address']) . '<br>' . e(SITE['phone1']) . '</td></tr>');
    $t = [order_intro($o), '', 'ORDER ' . $o['id'], str_repeat('-', 30)];
    foreach ($o['items'] as $it) $t[] = $it['qty'] . ' x ' . $it['name'] . '  ' . eur($it['price'] * $it['qty']);
    $t[] = str_repeat('-', 30);
    $t[] = 'Subtotal: ' . eur($o['subtotal']);
    if ($o['discount_amount'] > 0) $t[] = 'Discount: -' . eur($o['discount_amount']);
    if ($o['delivery'] > 0) $t[] = 'Delivery: ' . eur($o['delivery']);
    $t[] = 'TOTAL: ' . eur($o['total']); $t[] = '';
    $t[] = 'Order type: ' . $o['order_type_label']; $t[] = 'Ready by: ' . $o['ready_time'];
    $t[] = ''; $t[] = SITE['name'] . ' · ' . SITE['address'] . ' · ' . SITE['phone1'];
    $subject = strtr(ORDER['email_subject'], ['{restaurant}' => SITE['name'], '{name}' => $o['name'], '{order_id}' => $o['id']]);
    return [$subject, implode("\n", $t), $html];
}

/** Restaurant notification: [subject, text, html] */
function order_staff_email($o)
{
    $rows = mail_detail_rows(['Order number' => $o['id'], 'Order type' => $o['order_type_label'], 'Ready by' => $o['ready_time'], 'Name' => $o['name'],
        'Phone' => $o['phone'], 'Email' => $o['email'], 'Address' => order_address($o), 'Spicy level' => $o['spicy_label'], 'Notes' => $o['instructions'],
        'Placed at' => $o['datetime']]);
    $html = mail_wrap('New order received from ' . e($o['name']),
        mail_details_block($rows) . '<tr><td style="padding:14px 36px 30px">' . mail_items_table($o) . '</td></tr>', 50);
    $t = ['New order received from ' . $o['name'], str_repeat('=', 30), 'Order: ' . $o['id'], 'Placed at: ' . $o['datetime'], 'Name: ' . $o['name'],
        'Phone: ' . $o['phone'], 'Email: ' . $o['email'], 'Type: ' . $o['order_type_label']];
    if (order_address($o) !== '') $t[] = 'Address: ' . order_address($o);
    if ($o['spicy_label']) $t[] = 'Spicy: ' . $o['spicy_label'];
    if ($o['instructions']) $t[] = 'Notes: ' . $o['instructions'];
    $t[] = ''; $t[] = 'ITEMS:';
    foreach ($o['items'] as $it) $t[] = '  ' . $it['qty'] . ' x ' . $it['name'] . ' (' . $it['cat'] . ') ' . eur($it['price'] * $it['qty']);
    $t[] = '';
    if ($o['discount_amount'] > 0) $t[] = 'Discount: -' . eur($o['discount_amount']) . ($o['coupon'] ? ' [' . $o['coupon'] . ']' : '');
    if ($o['delivery'] > 0) $t[] = 'Delivery: ' . eur($o['delivery']);
    $t[] = 'TOTAL: ' . eur($o['total']); $t[] = 'Ready by: ' . $o['ready_time'];
    return [ORDER['notify_subject'] . ' — ' . $o['id'], implode("\n", $t), $html];
}

/* ------------------------------------------------------------------------
 * Place an order from POST data. Returns ['ok'=>bool, 'msg'=>..., 'order'=>...]
 * ---------------------------------------------------------------------- */
function order_place($post)
{
    $fail = fn($m) => ['ok' => false, 'msg' => $m];
    if (!ORDER['enabled']) return $fail(ORDER['closed_message']);
    if (!ordering_open()['open_now']) return $fail('We’re currently closed. Please come back during our opening hours to place your order.');
    if (!empty($post['website'])) return $fail('Something went wrong.');                    // honeypot (bots fill it)
    if (!order_rate_ok()) return $fail('Too many orders in a short time. Please wait a few minutes.');

    $str = fn($k, $max = 200) => mb_substr(trim((string)($post[$k] ?? '')), 0, $max);

    // Rebuild the lines from SERVER prices — the browser only sends ids + quantities.
    $cart = json_decode((string)($post['cart'] ?? '[]'), true);
    if (!is_array($cart) || !$cart) return $fail('Your cart is empty.');
    $all = order_items(); $lines = []; $subtotal = 0.0;
    foreach (array_slice($cart, 0, 100) as $row) {
        $id = (string)($row['key'] ?? '');
        if (!isset($all[$id])) continue;
        $qty = min(50, max(1, (int)($row['qty'] ?? 1)));
        if (isset($lines[$id])) { $lines[$id]['qty'] = min(50, $lines[$id]['qty'] + $qty); continue; }
        $it = $all[$id];
        $lines[$id] = ['key' => $id, 'name' => $it['name'], 'price' => $it['price'], 'qty' => $qty, 'cat' => $it['cat'], 'sub' => $it['sub']];
    }
    if (!$lines) return $fail('Your cart items are no longer available. Please add them again.');
    foreach ($lines as $l) $subtotal += $l['price'] * $l['qty'];

    $name = $str('name', 100); $email = $str('email', 150); $phone = $str('phone', 40);
    $type = (string)($post['order_type'] ?? '');
    $missing = [];
    if ($name === '') $missing[] = 'Full name';
    if ($email === '') $missing[] = 'Email';
    if ($phone === '') $missing[] = 'Phone';
    if (!isset(ORDER['order_types'][$type])) return $fail('Please choose an order type.');
    $isDelivery = $type === 'delivery';
    if ($isDelivery && $str('address1') === '') $missing[] = 'Address line 1';
    if ($isDelivery && $str('postcode', 20) === '') $missing[] = 'Postal code';
    if ($missing) return $fail('Please fill: ' . implode(', ', $missing));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return $fail('Please enter a valid email.');
    if (!preg_match('/^[0-9+()\/.\s-]{6,40}$/', $phone)) return $fail('Please enter a valid phone number.');
    $perMail = (int)(ORDER['per_email_day'] ?? 3); $perHour = (int)(ORDER['all_per_hour'] ?? 40);
    if (!order_cap_ok('email:' . $email, $perMail, 86400)) return $fail('We already received several orders for this e-mail address today. Please call us on ' . SITE['phone1'] . '.');
    if (!order_cap_ok('all', $perHour, 3600)) return $fail('We are very busy right now. Please call us on ' . SITE['phone1'] . ' to place your order.');

    $coupon = trim((string)($post['coupon'] ?? '')) !== '' ? order_coupon($post['coupon']) : ['ok' => false];
    $discount = order_discount($coupon, $subtotal);
    $delivery = $isDelivery ? order_delivery_charge($str('postcode', 20)) : 0.0;
    $spicyKey = (string)($post['spicy'] ?? '');

    $o = [
        'id' => 'ORD-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)),
        'datetime' => date('Y-m-d H:i'),
        'name' => $name, 'email' => $email, 'phone' => $phone,
        'order_type' => $type, 'order_type_label' => ORDER['order_types'][$type],
        'address1' => $isDelivery ? $str('address1') : '', 'address2' => $isDelivery ? $str('address2') : '', 'postcode' => $isDelivery ? $str('postcode', 20) : '',
        'spicy_label' => ORDER['spicy_levels'][$spicyKey] ?? '',
        'instructions' => $str('instructions', 1000),
        'items' => array_values($lines),
        'subtotal' => round($subtotal, 2), 'discount_amount' => round($discount, 2), 'coupon' => !empty($coupon['ok']) ? $coupon['code'] : '',
        'delivery' => round($delivery, 2), 'total' => round(max(0, $subtotal - $discount + $delivery), 2),
        'ready_time' => date('H:i', time() + ORDER['ready_minutes'] * 60),
    ];

    // 1) Save the order (kitchen screen + history). Kitchen names in Dutch, from the menu.
    require_once __DIR__ . '/orders-store.php';
    require_once __DIR__ . '/menu.php';
    $mi = menu_items();
    $o['lang'] = defined('LANG') ? LANG : 'en';
    foreach ($o['items'] as &$ln) $ln['kitchen_name'] = isset($mi[$ln['key']]) ? mt($mi[$ln['key']]['name'], 'nl') : $ln['name'];
    unset($ln);
    $stored = !empty(ORDER['kitchen_screen']) && orders_save_new($o);

    // 2) E-mail the restaurant. Without the kitchen screen this e-mail is the only copy, so then it must arrive.
    mail_config_load();
    [$sSub, $sText, $sHtml] = order_staff_email($o);
    $delivered = false;
    foreach (MAIL['order_notify'] as $to) $delivered = postmark_send($to, $sSub, $sText, $sHtml, $o['email']) || $delivered;
    if (!$delivered && !$stored) return $fail('Sorry, we could not send your order right now. Please call us on ' . SITE['phone1'] . ' to place it.');
    order_rate_ok(true);
    order_cap_ok('email:' . $email, $perMail, 86400, true); order_cap_ok('all', $perHour, 3600, true);

    // 3) Customer confirmation
    [$cSub, $cText, $cHtml] = order_customer_email($o);
    $o['confirmation_sent'] = postmark_send($o['email'], $cSub, $cText, $cHtml);
    return ['ok' => true, 'order' => $o];
}

/** Session only for checkout/thank-you (CSRF token + last order). */
function order_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
        session_name('nani_order');
        session_start();
    }
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}


/** Short thank-you after pickup with the review ask (sent once, when the kitchen marks the order "Afgehaald"). */
function order_thanks_email($o)
{
    $lang = $o['lang'] ?? 'en'; $first = explode(' ', trim($o['name']))[0];
    $t = ['en' => ['Thanks for ordering at NANI', "Hi $first,\n\nThanks for ordering at NANI. We hope it tasted the way it should.\n\nSee you on Gentplaats,\nNANI"],
          'nl' => ['Bedankt voor je bestelling bij NANI', "Hallo $first,\n\nBedankt voor je bestelling bij NANI. We hopen dat het gesmaakt heeft.\n\nTot op de Gentplaats,\nNANI"],
          'fr' => ['Merci pour votre commande chez NANI', "Bonjour $first,\n\nMerci pour votre commande chez NANI. Nous espérons que vous vous êtes régalé.\n\nÀ bientôt sur la Gentplaats,\nNANI"]][$lang] ?? null;
    $t = $t ?? ['Thanks for ordering at NANI', "Hi $first,\n\nThanks for ordering at NANI. We hope it tasted the way it should.\n\nSee you on Gentplaats,\nNANI"];
    $html = mail_wrap(e($t[0]), '<tr><td style="padding:0 36px 10px"><p style="margin:0 0 6px;font-size:15px;line-height:1.65;color:#444">' . nl2br(e($t[1])) . '</p></td></tr>' . mail_review_block($lang)
        . '<tr><td style="padding:18px 36px 30px;text-align:center;color:#8a7b68;font-size:12px;line-height:1.6">' . e(SITE['full_name'] ?? SITE['name']) . ' &middot; ' . e(SITE['address']) . '</td></tr>');
    return [$t[0], $t[1] . (review_link() ? "\n\nGoogle review: " . review_link() : ''), $html];
}
