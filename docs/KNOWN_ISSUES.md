# Known issue register

Status 5 Dec 2026. Severity: High = blocks a launch step, Medium = fix soon, Low = when convenient.
QA ids refer to `NANI_Project_Upload/QA_REVIEW.md`.

| Id | Sev | Issue | Impact | Next step | Owner |
|---|---|---|---|---|---|
| K-01 | High | No working e-mail. Old Postmark key never delivered; Brevo SMTP key not filled in | Order and event e-mails, weekly report don't arrive. Orders are still saved and shown on the kitchen screen | Make Brevo account, add DNS records, paste key in `smtp-config.php` | Nish (account), Zelda (setup) |
| K-02 | High | Allergens are a draft from Operations, not checked by the kitchen (QA WEB-05) | Online ordering must stay off (EU 1169/2011). Allergens hidden on the public menu | Chef checks each dish in Admin → Menu and ticks "nagekeken" | Chef / Nish |
| K-03 | High | Not uploaded yet; `.htaccess` blocking rules only verifiable on Apache (QA WEB-02) | Site not live | Upload per `DEPLOYMENT.md`, run §3 curl checks | Nish (go), Zelda |
| K-04 | Medium | Admin can log in from any network (`admin_anywhere` on) (QA WEB-03) | Larger attack surface; mitigated by strong password + rate limit | Keep on while Nish works remotely; switch off in Admin → Wifi & instellingen once a fixed IP exists | Nish |
| K-05 | Low | Zenchef widget and Google Analytics are off. A consent banner now gates both (branch claude/consent-seo-a11y) | Booking works via the Zenchef page; no visit statistics | To switch on: set `ZENCHEF_WIDGET_ON` / `SEO['ga_id']` in site.php, and adjust the cookie sentence in privacy.php | Nish |
| K-06 | Medium | No ticket printer bought yet; iPad cannot print silently | Tickets print only from a PC browser with auto-print | Buy Epson TM-m30III (Ethernet), shared with TableFlow | Nish (purchase) |
| K-07 | Medium | Two clocks and two menus (website vs TableFlow) | Double entry, mismatched hours | Decision: website clock + website menu as the single source (QA recommendation) | Nish / Satoshi |
| K-08 | Low | "Site by Cooking Lunch" credit in footer and mail footer | Brand/agency relationship | Decide keep or remove | Nish |
| K-09 | Low | Repository is public on GitHub | Code visible (no secrets in it) | Make the repo private (GitHub → Settings) | Nish |
| K-10 | Low | Privacy page is a careful draft | Should be confirmed | Have it read by a lawyer or Acufin's legal partner | Nish |
| K-11 | Low | Images served at full size (no responsive `srcset`) | Slower on mobile data | Generate 800/1600 px versions after the photo shoot | Zelda |
| K-12 | Low | Ops' per-dish "check" notes in the menu editor are in English | Kitchen reads English notes | Translate when the chef reviews | Zelda |
| K-14 | Low | After `nani-data/` is created on a live site, the old copies stay in `site/data` (blocked) | Duplicate personal data until removed | Admin shows a warning; delete the old files after checking | Nish |
| K-13 | Low | `site/service-worker.js` only exists to clear the old site's cache | None | Delete a few months after launch | Zelda |

Closed overnight 5 Dec: data migration into `nani-data` (PR2-1), atomic retention rewrite (PR2-2), setup code CHANGE-ME accepted (WEB-01), data in web root (WEB-02, code side),
Google Fonts IP leak, no retention, staff app worker removed by the site, no 404 page, content hidden
without JS, order-form mail abuse limits (WEB-04), CSV formula injection and print GET (WEB-07).
