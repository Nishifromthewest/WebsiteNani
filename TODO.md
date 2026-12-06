# NANI website — to do

Status 5 Dec 2026. Tick items off as you go (`[x]`).

## 1. Before going live (blocking)
- [ ] **Get e-mail working.** The old Postmark key (from Cooking Lunch) accepts mails but never delivers them;
      it has been removed from this folder. Choose one:
  - [ ] Brevo (recommended): make an account at brevo.com → add domain `naniantwerp.be` → add Brevo's DNS
        records at GoDaddy (don't touch the Microsoft 365 mail records) → SMTP & API → SMTP → generate a key.
  - [ ] Paste the SMTP login in `'user'` and the key in `'pass'` in `site/includes/smtp-config.php`.
  - [ ] Test: place a takeaway order, check http://localhost:8000/__maildiag and both inboxes.
- [ ] Decide on the agency credits: "Site by Cooking Lunch" in `site/includes/footer.php` and the
      "Powered by Cooking Lunch" mail footer (`'email_cooking_lunch'` in `site/includes/order-config.php`).
- [ ] Upload to Hostinger following `docs/DEPLOYMENT.md` (make `nani-data/` next to `public_html` first).
- [x] Change the staff setup code and cron key in `site/staff/includes/config.php` to new random values. (5 Dec, launch package)
- [ ] Open `/staff/admin.php` on the live site and create the admin password with the setup code.
- [x] `site/robots.txt`: put the real domain on the `Sitemap:` line. (5 Dec)

- [x] Root `.htaccess` written (clean URLs, blocks settings/data, HTTPS redirect ready to switch on). (5 Dec)
- [x] Privacy page `/privacy` (EN/NL/FR, draft: have it checked) linked in footer and checkout. (5 Dec)
- [x] Delivery off until own delivery (March 2027); online ordering off until allergens are checked. (5 Dec)
- [x] ISSHIN hours/handle hidden until filled in (ISSHIN page shows "soon"). (5 Dec)
- [x] Google Fonts self-hosted (no visitor IP to Google). (5 Dec)
- [x] Data folder outside the web root (`nani-data/`), data retention, privacy page v2. (5 Dec)
- [x] Order-form limits against mail abuse; CSV export fix. (5 Dec)

## 2. Set up in the admin (owner)
- [ ] Personeel: password and PIN (4–6 digits) for Olivier, Nicole, Hajar and Mie.
- [ ] Wifi & instellingen: add the restaurant's public IP to the wifi lock; register the counter tablet
      (sign in as admin on the tablet → "Maak van dit toestel de toog-tablet").
- [ ] Ask the internet provider for a **fixed IP** (the wifi lock depends on it).
- [ ] Weekrapport: report e-mail address + Google review link (Google Business Profile → "Ask for reviews").
- [ ] Dashboard: hourly rates per person (for the staff-cost figures).
- [ ] Cron job at the host, every day ~11:00: `https://naniantwerp.be/staff/cron.php?key=<cron key>` (weekly report, daily stock mail, clean-up).
- [ ] Voorraad: set the address for the daily stock mail in Admin → Voorraad (off until then).

## 3. Kitchen
- [ ] Ticket printer (80 mm) as the Windows default printer on the kitchen PC.
- [ ] `keukenscherm.bat`: change `localhost:8000` to the live address, start the kitchen PC with it,
      switch on "Automatisch afdrukken" on the kitchen screen.

## 4. Content (from the kitchen and the owner)
- [ ] **Allergens** for every dish: Admin → Menu. A draft from Operations is filled in (5 Dec) with notes on
      what to check; the chef checks each dish and ticks "nagekeken". Only then do they show on the site.
- [ ] Check prices against the brandbook menu; nothing marked [€] may go live unconfirmed.
- [ ] HACCP lists and temperature limits: check against your own HACCP plan / autocontrolegids.
- [ ] Suppliers for the stock list (names + WhatsApp numbers).
- [ ] ISSHIN opening hours and Instagram handle in `site/includes/site.php` → `ISSHIN`
      (now `[hours]` / `[handle]`).
- [x] Food photos: Nish keeps the current photos (5 Dec). Add real night shots from the photo shoot
      alongside them over time (shot list doc); files in `site/assets/images/`.

## 5. After launch
- [ ] Back up `site/data/` and `site/staff/data/` regularly (menu, orders, clock, HACCP).
- [ ] Check that Zenchef shows the brass colour (primaryColor `d9a55b`).
- [ ] After a few months: delete `site/service-worker.js` (it only clears the old site's cache).
- [ ] Working-time registration: Belgian rules planned from 1 Jan 2027 — check with the social secretariat
      that the clock export covers it.
- [ ] Later, optional: own Postmark account on naniantwerp.be instead of Brevo.
