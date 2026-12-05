<?php
/**
 * menu-data.php — the menu, in the visitor's language.
 * The menu is no longer edited here: use Admin → Menu (/staff/admin.php?p=menu).
 * It is stored in data/menu.json (starting point: includes/menu-seed.json). See includes/menu.php.
 */
require_once __DIR__ . '/menu.php';
return menu_legacy(defined('LANG') ? LANG : 'en');
