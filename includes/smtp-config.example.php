<?php
/**
 * smtp-config.php — how the website sends its e-mails (order confirmations, review asks, event requests,
 * weekly report). SERVER-SIDE ONLY (.htaccess blocks /includes/). Never share or upload this file publicly.
 *
 * Fill in ONE provider below. As long as 'pass' is empty the site falls back to Postmark (mail-config.php).
 *
 * A) Mailbox at your web host (e.g. bestellingen@naniantwerp.be) — host, port and login are in your
 *    hosting control panel under E-mail. Usually: host 'tls://' + server name, port 587, secure 'starttls'.
 * B) Brevo (EU, free up to 300 mails/day): Brevo → SMTP & API → SMTP tab.
 *      host 'smtp-relay.brevo.com', port 587, secure 'starttls', user = the SMTP login shown there,
 *      pass = an SMTP key you generate there, from_email = a sender you verified in Brevo.
 * C) Gmail (quick test): myaccount.google.com/apppasswords (needs 2-Step Verification).
 *      host 'smtp.gmail.com', port 465, secure 'ssl', user/from_email = nani.antwerp@gmail.com, pass = app password.
 */
const SMTP = [
    // Set up for Brevo. Only 'user' and 'pass' still need filling in (Brevo → SMTP & API → SMTP).
    'host'       => 'smtp-relay.brevo.com',
    'port'       => 587,
    'secure'     => 'starttls',               // 'ssl' (port 465) or 'starttls' (port 587)
    'user'       => '',                       // ← "Login" shown in Brevo, looks like 123abc@smtp-brevo.com
    'pass'       => '',                       // ← SMTP key you generate in Brevo
    'from_email' => 'bestellingen@naniantwerp.be', // the address customers see (domain verified in Brevo)
    'from_name'  => 'NANI Antwerp',
];
