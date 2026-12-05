<?php
/**
 * mail-config.php — Postmark e-mail settings. SERVER-SIDE ONLY.
 * This file is never sent to the browser (PHP runs it, and .htaccess blocks /includes/).
 * Keep it out of public repositories — it contains the Postmark server token.
 */
const MAIL = [
    'postmark_token' => '',
    'sender_name'    => 'Nani Antwerp',
    'sender_email'   => 'dont-reply@cookinglunch.com',   // must be a verified Sender Signature/domain in Postmark
    'reply_to'       => 'nani.antwerp@gmail.com',        // where customers' replies go
    'message_stream' => 'outbound',
    // Staff addresses that receive every new online order:
    'order_notify'   => ['nani.antwerp@gmail.com'],
];
