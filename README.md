# NANI × ISSHIN — website and staff platform

Everything for naniantwerp.be in one folder. The website lives in `site/` (that folder is the web root).
Open items are in **TODO.md**.

## What's in it
- **Public website** (EN / NL / FR), in the NANI brandbook style: home, menu, takeaway menu, online ordering,
  reservation (Zenchef), groups & events page (`/events`), ISSHIN day page (`/isshin`), gallery, contact.
- **Staff platform** `/staff` (Dutch): clock in/out with breaks, kitchen screen with live online orders and
  ticket printing, HACCP checklists and temperatures, menu & allergen lookup, stock, roster, hours, requests.
- **Counter tablet** `/staff/toog.php`: one shared tablet, name + PIN, in / break / out.
- **Owner admin** `/staff/admin.php`: overview, dashboard (hours, staff cost, online revenue), menu editor,
  orders, events inbox, clock corrections with audit trail, hours + CSV, roster, HACCP + FAVV export, stock,
  staff (passwords + PINs), requests, notice board, weekly report, wifi lock and settings.
- **Weekly report** by e-mail every Monday, and a **Google review ask** after takeaway orders.

## Secrets are not in this repository
`site/includes/smtp-config.php`, `site/includes/mail-config.php` and `site/staff/includes/config.php` are
git-ignored because they hold keys and codes. Each has a `*.example.php` next to it: copy it without
".example", fill it in, and upload it to the host. The live data folders (`site/data/`, `site/staff/data/`)
are ignored too.

## Requirements
PHP 8.1+ on Apache with mod_rewrite, and the PHP extensions curl, openssl and mbstring. No database:
everything is stored in JSON files. On the host they live in a `nani-data/` folder **next to** the web root
(created by hand, used automatically); without it the site falls back to `site/data/` and `site/staff/data/`
(blocked by `.htaccess`) and the admin shows a warning.

## Docs
- `docs/DEPLOYMENT.md`: Hostinger upload, environment, post-upload checks, rollback, domain transfer.
- `docs/QA_CHECKLIST.md`: what to test after each upload, with the 5 Dec staging results.
- `docs/KNOWN_ISSUES.md`: open issues with owner and next step.

## Run it locally (Windows)
Double-click `site/start-local.bat` → http://localhost:8000. Mail check: http://localhost:8000/__maildiag.
`start-local.bat`, `dev-router.php` and `keukenscherm.bat` are for local use only: don't upload them.

## Put it online
Follow `docs/DEPLOYMENT.md`.

## Where to change what
| What | File |
|---|---|
| Phone, e-mail, address, opening hours, social links, ISSHIN hours/handle, Zenchef | `site/includes/site.php` |
| Homepage texts and images (EN/NL/FR) | `site/includes/home-content.php` |
| Interface texts, page titles, events page texts | `site/includes/translations.php` |
| Menu, prices, sold out, allergens | Admin → Menu (stored in `site/data/menu.json`; start menu `site/includes/menu-seed.json`) |
| Online ordering: types, delivery fees, e-mail texts | `site/includes/order-config.php` |
| **How e-mails are sent** (Brevo, own mailbox, Gmail) | `site/includes/smtp-config.php` — secret |
| Who receives orders, old Postmark fallback | `site/includes/mail-config.php` — secret |
| Staff setup code, cron key, work areas | `site/staff/includes/config.php` |
| Logo, lantern mon, ISSHIN record mark | `site/includes/brand.php` |
| Colours, fonts, layout | `site/assets/style.css` |
| Photos | `site/assets/images/` + smaller copies in `site/assets/images/w/` (name-640.webp, name-1200.webp). After adding a photo, make both copies (any image editor, WebP, quality ~78); without them the site uses the original |

## Brand rules built in
Palette from the room (Night Black #141210, Brass #D9A55B, Teak #5E3520, Plaster #B8A68C, Canvas #EDE4D3,
Moss #2E3A2B, Shu #B0352B accent only); fonts Jost, Shippori Mincho B1, Zen Maru Gothic; no € on menu prices;
no exclamation marks or "best sushi" claims; the old serif "Nani" logo is retired.

## Good to know
- Online orders are saved in `site/data/orders.jsonl` before any e-mail is sent, so an order is never lost
  if mail fails; the kitchen screen shows it either way.
- Clock, HACCP and order logs are append-only; only the admin can void or correct, with a reason.
- Every e-mail attempt is logged in `site/data/mail-log.jsonl`.
- **Back up** the `nani-data/` folder: it holds the menu, orders, clock and HACCP records.
- Data retention runs by itself (daily, on admin visits and the cron): order contact details are wiped after
  6 months, unbooked event enquiries deleted after 12 months, mail log lines after 6 months.
- The secrets in this folder are blank on purpose (mail keys). Your filled-in copies stay in your local
  `nani-site-renewed2.0` folder, together with your test data (users, clock entries, test orders).
