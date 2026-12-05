# Final QA checklist

Run after every upload. "Staging" = the local test run of 5 Dec 2026 (PHP built-in server, external
requests blocked). "Live" = to be ticked on Hostinger after upload.

| # | Check | Staging 5 Dec | Live |
|---|---|---|---|
| 1 | All public pages load in EN/NL/FR, desktop + mobile (72 loads), no PHP or JS errors | PASS | ☐ |
| 2 | No horizontal scroll on 390 px mobile | PASS | ☐ |
| 3 | No exclamation marks, no "best in Antwerp", no discount talk in copy | PASS | ☐ |
| 4 | Unknown URL shows the NANI 404 page with status 404 | PASS | ☐ |
| 5 | Content visible with JavaScript off | PASS | ☐ |
| 6 | No requests to fonts.googleapis.com / gstatic (fonts self-hosted) | PASS | ☐ |
| 7 | Privacy page v2 linked in footer and checkout, EN/NL/FR | PASS | ☐ |
| 8 | Footer shows NIS BV and BE 1031.103.763; phone 0488 00 72 73 present | PASS | ☐ |
| 9 | Checkout and thank-you pages are noindex; sitemap.xml lists public pages | PASS | ☐ |
| 10 | Menu shows no allergen lines while dishes are unchecked | PASS | ☐ |
| 11 | Online ordering shows "closed" message (ordering off until allergens signed off) | PASS | ☐ |
| 12 | /reservation hands over to the Zenchef booking page (302); no Zenchef script on NANI pages | PASS | ☐ |
| 13 | Events form saves an enquiry; it appears in Admin → Events | PASS | ☐ |
| 14 | Settings, data and includes folders return 403 (`docs/DEPLOYMENT.md` §3) | Not testable locally (Apache rules) | ☐ |
| 15 | Admin shows no "data inside the web root" warning (nani-data in place) | Fallback tested; outside-folder path PASS | ☐ |
| 16 | Admin setup refuses the example code; admin login works; wrong password rate-limited | PASS | ☐ |
| 17 | Every admin tab (15) and staff tab opens; add/edit/delete flows work (59 checks) | PASS | ☐ |
| 18 | Staff cannot open admin; anonymous users get the login page; cron without key → 403 | PASS | ☐ |
| 19 | Staff app: install card, bottom nav on phone, badges refresh, offline page | PASS | ☐ |
| 20 | Kitchen screen shows a test order; ticket prints on the 80 mm printer | Screen PASS; printer NOT TESTED (no printer) | ☐ |
| 21 | Order e-mail reaches the restaurant inbox and the guest (Brevo) | BLOCKED (no Brevo key) | ☐ |
| 22 | Order limits: 4 per visitor / 10 min, 3 per e-mail / day, 40 per hour overall | Unit PASS; end-to-end NOT TESTED (ordering off) | ☐ |
| 23 | CSV exports (hours, HACCP) open in Excel; formula-looking text is prefixed | Unit PASS | ☐ |
| 24 | Data retention: old order contact details wiped, old enquiries deleted | Unit PASS | ☐ |
| 25 | HTTPS certificate valid, http → https redirect on | NOT TESTED (host) | ☐ |
| 26 | Weekly report cron runs on Monday | NOT TESTED (host) | ☐ |
| 27 | Accessibility: axe-core (WCAG 2 A/AA + best practice) on 13 pages, desktop + phone: 0 violations | PASS | ☐ |
| 28 | Cookie banner (when GA or Zenchef widget is on): nothing loads before consent, refuse in one click, choice remembered, footer link reopens | PASS (9/9, test config) | ☐ |
| 29 | Admin → Menu → Allergenen nakijken: ticked dishes become checked with name and time, show on the menu | PASS | ☐ |

Before switching **online ordering on**: rows 10, 20, 21, 22 live PASS, the chef has ticked "nagekeken" on
every dish, and `'enabled' => true` in `site/includes/order-config.php`.
