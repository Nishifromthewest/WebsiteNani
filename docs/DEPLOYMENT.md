# Deploying naniantwerp.be (Hostinger)

Status 5 Dec 2026. Nothing has been uploaded yet: uploading, DNS and the domain transfer need Nish's go.
This is a plain PHP site (no database, no build step). The "production build" is the contents of `site/`
minus the local-only files, zipped as `nani-site-upload.zip`.

## 1. Environment

| Item | Value |
|---|---|
| PHP | 8.1 or newer (8.2/8.3 fine). Extensions: curl, openssl, mbstring, json |
| Web server | Apache with `mod_rewrite` (Hostinger default). `mod_expires` and `mod_deflate` used when present |
| Web root | `public_html/` = contents of `site/` |
| Data folder | `nani-data/` **next to** `public_html/` (not inside it). The site uses it automatically when it exists and is writable; otherwise it falls back to `site/data` and `site/staff/data` (blocked by `.htaccess`) and the admin shows a warning |
| Secrets (not in git) | `includes/smtp-config.php` (Brevo SMTP), `includes/mail-config.php` (who gets orders), `staff/includes/config.php` (setup code, cron key). Copy from the `*.example.php` files |
| Cron | Daily 11:00: `curl -s "https://naniantwerp.be/staff/cron.php?key=<cron_key>"` (weekly report on Mondays, daily stock mail, data retention) |
| Time zone | `Europe/Brussels` (set in code) |
| HTTPS | Hostinger free SSL. Then uncomment the HTTPS redirect block at the top of `.htaccess` |

Do **not** upload `start-local.bat`, `dev-router.php` or `keukenscherm.bat` (they are blocked anyway). The `*.example.php` files are harmless.

## 2. First upload (step by step)

1. **Back up first.** If anything is live on the domain now (old Cooking Lunch site), download a full copy
   (hPanel → Files → Backups, or File Manager → select all → Compress → Download). Keep it until the new
   site has run a week. This is the rollback.
2. hPanel → Websites → add `naniantwerp.be` (or the temporary Hostinger subdomain to test first).
3. File Manager → go **one level above** `public_html` → New folder `nani-data` (permission 750).
4. Open `public_html`, upload `nani-site-upload.zip`, right-click → Extract. Check that `index.php`
   sits directly in `public_html` (not in `public_html/site/`).
5. Fill the secrets on the server (File Manager → Edit):
   - `includes/smtp-config.php`: Brevo SMTP login and key.
   - `includes/mail-config.php`: the address(es) that receive orders.
   - `staff/includes/config.php`: already has a new random setup code and cron key in the launch zip.
6. hPanel → Advanced → PHP Configuration → PHP 8.2 or 8.3.
7. hPanel → Security → SSL → install the free certificate. Then edit `.htaccess` and uncomment the
   "Force HTTPS" block.
8. Open `https://<domain>/staff/admin.php` → create the admin password with the setup code.
   The admin should **not** show the "data still inside the web root" warning. If it does, step 3 failed.
9. hPanel → Advanced → Cron Jobs → daily, 11:00, the curl line from section 1.
10. Run the post-upload checks (section 3) and the QA checklist (`docs/QA_CHECKLIST.md`).

## 3. Post-upload checks (copy-paste)

Every line must print the code after `→`.

```bash
D=https://naniantwerp.be
curl -s -o /dev/null -w "%{http_code}\n" $D/                                   # → 200
curl -s -o /dev/null -w "%{http_code}\n" $D/menu                               # → 200
curl -s -o /dev/null -w "%{http_code}\n" $D/privacy                            # → 200
curl -s -o /dev/null -w "%{http_code}\n" $D/does-not-exist                     # → 404
curl -s -o /dev/null -w "%{http_code}\n" $D/includes/smtp-config.php           # → 403
curl -s -o /dev/null -w "%{http_code}\n" $D/staff/includes/config.php          # → 403
curl -s -o /dev/null -w "%{http_code}\n" $D/data/orders.jsonl                  # → 403
curl -s -o /dev/null -w "%{http_code}\n" $D/staff/data/settings.json           # → 403
curl -s -o /dev/null -w "%{http_code}\n" $D/includes/menu-seed.json            # → 403
curl -s -o /dev/null -w "%{http_code}\n" "$D/staff/cron.php?key=wrong"         # → 403
curl -s $D/robots.txt | grep Sitemap                                           # → Sitemap: https://naniantwerp.be/sitemap.xml
curl -sI $D/assets/fonts/fonts.css | grep -i content-type                      # → text/css
```

If any of the data/settings lines returns **200**, take the site offline (rename `index.php`) and fix
`.htaccess` before anything else.

## 4. Updating later

1. Download a copy of `public_html` (or use hPanel backups) before each update.
2. Upload only the changed files, or a new zip **without** the three secret files and without `data/`
   folders, so live settings and data are not overwritten.
3. The live menu is `nani-data/site/menu.json` (edited in Admin → Menu). Changes to `menu-seed.json`
   do not reach a live site that already has a saved menu.

## 5. Rollback

| What went wrong | Do this |
|---|---|
| New site broken after first upload | hPanel → Files → Backups → restore the backup from step 2.1, or delete `public_html` contents and extract the downloaded copy |
| A later update broke something | Re-upload the files from the copy made before the update. Data in `nani-data/` is untouched by code updates |
| Menu edit gone wrong | `nani-data/site/menu-history/` holds the last 60 versions: copy one over `menu.json` |
| Domain/DNS problem after moving to Hostinger | Point the nameservers back to GoDaddy's (note them **before** changing). Leave the Microsoft 365 mail records (MX, autodiscover, SPF) exactly as they are in both places |
| E-mail fails | Orders are still saved and shown on the kitchen screen. Check `/staff/admin.php` → Instellingen and the mail log `nani-data/site/mail-log.jsonl` |

Git: every release is a commit on `main` in https://github.com/Nishifromthewest/WebsiteNani.
`git checkout <previous hash> -- site/` gives the files of the previous release.

## 6. Domain transfer GoDaddy → Hostinger (when Nish decides)

1. Write down every DNS record at GoDaddy (screenshot the DNS page), especially MX, TXT (SPF/DKIM/DMARC),
   CNAME `autodiscover` for Microsoft 365, and Brevo's records.
2. Recreate them in Hostinger's DNS zone **before** switching nameservers.
3. Unlock the domain at GoDaddy, request the EPP/auth code, start the transfer in Hostinger.
4. After the transfer: send a test mail to and from the restaurant mailbox, place a test order.

Not legal or tax advice. Hosting contracts and the domain transfer are purchases: Nish's call.

## 7. TableFlow kitchen screen link (optional)

Agreed with the TableFlow team on 5 Dec 2026. TableFlow runs on the kitchen PC behind the restaurant
router, so it **pulls** web orders and **pushes** status back; nothing at the restaurant needs an open port.

1. Copy `site/staff/includes/tableflow-config.example.php` to `tableflow-config.php` on the server and set
   `pull_key` to 40+ random characters. Give the same key to TableFlow (as its integration secret).
2. TableFlow calls, with header `Authorization: Bearer <pull_key>`:
   - `GET /staff/api/tableflow-orders.php?since=<cursor>` → `{orders:[…], cursor}` (oldest first, max 50).
     Each order: `{source:'web', externalId, createdAt, type, customer:{name (first name only)}, readyAt,
     note, lines:[{itemId, name, qty, unitPrice (cents)}], total (cents), status}`.
   - `POST /staff/api/tableflow-status.php` `{externalId, status: accepted|ready|done|cancelled}` (idempotent;
     "done" sends the review mail once, like the website kitchen screen).
3. Menu for TableFlow: `GET /staff/menu-export.php?key=<cron_key>`.
4. Check: `curl -H "Authorization: Bearer <pull_key>" https://naniantwerp.be/staff/api/tableflow-orders.php`
   returns JSON; without the header → 401; with `pull_key` empty → 404.

The website kitchen screen keeps working next to TableFlow as the fallback. Phone, e-mail and address
never leave the website (data minimisation).

## 8. Test first on test.naniantwerp.be (current site stays live)

1. Hostinger hPanel → Websites → Add website → **test.naniantwerp.be** (as its own site, so it gets its own
   folder). Note the IP address hPanel shows for it (Hosting → Details / DNS).
2. GoDaddy → naniantwerp.be → DNS → Add record: type **A**, name **test**, value = that Hostinger IP, TTL 1 hour.
   Change nothing else: the main site, `www` and all e-mail records (MX, SPF, autodiscover) stay as they are.
3. Upload the zip into the test site's `public_html`, create `nani-data` next to it, install the free SSL
   (can take up to an hour after the DNS record), then run the checks of section 3 with D=https://test.naniantwerp.be.
4. On any address other than naniantwerp.be the site shows a red "Testversie" bar and tells search engines
   not to index it. Optionally also password-protect the folder (hPanel → Advanced → Password protect directories).
5. Going live later = upload the same files to the real site's hosting and point the main domain there.
   Delete the `test` DNS record afterwards (or keep it for future tests).

## 9. Automatic updates from GitHub (no more zips)

Every merge into `main` makes GitHub publish the `site/` folder to the branch **`hostinger`**
(workflow `.github/workflows/hostinger.yml`). Hostinger pulls that branch into `public_html`.

One-time setup per website (do the test site first):
1. File Manager → download these three files from `public_html` to your computer (they hold passwords and are
   not in GitHub): `staff/includes/config.php`, `includes/smtp-config.php`, `includes/mail-config.php`.
2. Empty `public_html` (Hostinger needs an empty folder for Git). Leave `nani-data` (one level up) alone.
3. hPanel → Advanced → **Git** → Create a new repository:
   repository `https://github.com/Nishifromthewest/WebsiteNani.git`, branch **`hostinger`**, directory empty
   (= `public_html`) → Create → Deploy.
4. Upload the three files from step 1 back to the same places.
5. Same Git page → **Auto deployment** → copy the webhook URL. GitHub → repo → Settings → Webhooks → Add webhook →
   paste it as Payload URL, content type `application/json`, "Just the push event" → Add.
6. Check the site, then check that `/staff/admin.php` still accepts your admin password.

If the repo is made private later: hPanel Git shows an SSH key → add it in GitHub → Settings → Deploy keys
(read-only), and change the repository address to `git@github.com:Nishifromthewest/WebsiteNani.git`.
Undo: delete the repository in hPanel → Git and upload the zip as before.

## 10. Online ordering on/off

- **Test site** (any address other than naniantwerp.be): ordering is always on, at any hour, so the whole flow
  can be tried. Orders land in Staff → Keuken and Admin → Bestellingen. Mails only go out once Brevo is set up.
- **naniantwerp.be**: Admin → Bestellingen → "Online bestellen". The switch only turns on once every orderable
  dish has checked allergens in Admin → Menu (EU 1169/2011, food sold at a distance). Switching off is instant.
