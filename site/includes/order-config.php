<?php
/**
 * order-config.php — Online ordering settings (hardcoded).
 * Which dishes can be ordered: every dish in menu-data.php, unless its id is listed in ORDER_HIDDEN_ITEMS.
 * Ordering is only possible during the opening hours in site.php (HOURS).
 */
require_once __DIR__ . '/paths.php';

/** Is this a test copy of the site (test.naniantwerp.be, localhost)? Ordering is always on there, at any hour. */
function order_test_host()
{
    if (PHP_SAPI === 'cli') return false;
    $h = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    return $h !== '' && !in_array($h, ['naniantwerp.be', 'www.naniantwerp.be'], true);
}
/** Online ordering on? Live site: switch in Admin → Bestellingen, which only turns on once every orderable
 *  dish has checked allergens (EU 1169/2011). Test sites: always on, so the whole flow can be tried. */
function order_online_enabled()
{
    if (order_test_host()) return true;
    $st = json_decode((string)@file_get_contents(NANI_STAFF_DATA . '/settings.json'), true) ?: [];
    return !empty($st['online_ordering']);
}

define('ORDER', [
    'enabled'        => order_online_enabled(),     // false = Order Online page shows the closed message, nav link hidden
    'closed_message' => 'Online ordering is paused for now. Call us on +32 3 345 00 45 and we’ll take your order.',
    'intro_title'    => 'Order online',
    'intro_text'     => 'Pick your dishes, check out in a minute, collect at Gentplaats or eat in.',
    'ready_minutes'  => 30,
    'last_order_minutes' => 30,                  // no online orders in the last 30 min before closing (kitchen closes)                        // "ready by" = order time + this

    // true = orders are saved and shown on the kitchen screen (/staff → Keuken). The order is then accepted
    // even when the e-mail fails. Set to false to go back to e-mail only.
    'kitchen_screen' => true,

    // Order types shown at checkout (remove a line to disable it)
    // Delivery is off until NANI's own delivery starts (planned March 2027). To switch it back on, add
    // 'delivery' => 'Delivery' again and set delivery_rates for the Zuid postcodes first.
    'order_types'    => ['takeaway' => 'Takeaway', 'eatin' => 'Eat in'],
    // Spicy level choice at checkout ([] = don't ask)
    'spicy_levels'   => ['none' => 'Not spicy', 'medium' => 'Medium', 'hot' => 'Hot'],

    // Delivery charge: default for any postcode ('' = free) + specific postcodes
    'delivery_default' => '',
    'delivery_rates'   => [ /* '2000' => 2.50, '2018' => 3.50, */ ],

    // Discount codes (checked on the server — never visible in the page source)
    'discount_enabled' => true,
    'coupons' => [
        // ['code' => 'WELCOME10', 'type' => 'percent', 'value' => 10, 'start' => '', 'end' => ''],   // type: percent | fixed
    ],

    // Customer confirmation e-mail — tokens: {name} {ready_time} {restaurant} {order_id}
    'email_subject'  => 'Your order at {restaurant}',
    'email_body'     => "Hi {name},\n\nThanks, the kitchen has your order. It will be ready around {ready_time}.\n\nSee you on Gentplaats.\nNANI",
    'notify_subject' => 'New online order received',

    // Extra blocks in the customer e-mail
    'email_review_buttons' => true,               // Google / TripAdvisor buttons (only shown when SOCIAL has that URL)
    'email_social_icons'   => true,               // only shown when SOCIAL has URLs
    'email_cooking_lunch'  => true,               // "Powered by Cooking Lunch" footer

    'thankyou_title' => 'Thanks. Your order is in.',             // translated in translations.php ('thanks_title')
    'thankyou_text'  => 'A confirmation is on its way to your inbox.',   // translated ('thanks_text')

    // Anti-spam: max orders per visitor IP per 10 minutes
    'rate_limit'     => 4,      // orders per visitor (IP) per 10 minutes
    'per_email_day'  => 3,      // orders per e-mail address per 24 h (stops using the form to mail strangers)
    'all_per_hour'   => 40,     // all orders together per hour; above this guests are asked to call
]);

// Dish ids (from menu-data.php) that are NOT orderable online.
const ORDER_HIDDEN_ITEMS = [];
