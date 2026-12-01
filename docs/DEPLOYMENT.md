# Deployment — GoDaddy (cPanel) shared hosting

## 1. Requirements

- cPanel hosting with **PHP 8.2+** (8.1 minimum) and **MySQL 8 / MariaDB 10.4+**
- PHP extensions (normally on by default): `pdo_mysql`, `mbstring`, `intl`, `gd` (with JPEG/PNG/WebP), `fileinfo`, `openssl`, `dom`
- SSL certificate for the domain (GoDaddy-managed or AutoSSL)
- An email account for sending (GoDaddy/Microsoft 365 email, or a transactional service such as Postmark/Brevo)

In cPanel → **Select PHP Version** (or MultiPHP Manager), choose 8.2+ and tick the extensions above.

## 2. Recommended folder layout (keeps private files out of the web root)

```
/home/USERNAME/
├── wellness_app/          ← upload app/, config/, database/, routes/, storage/, cli/ here
└── public_html/           ← upload the CONTENTS of public/ here (index.php, .htaccess, assets/, uploads/)
```

1. Upload with SFTP/FTP or cPanel File Manager (zip → upload → Extract). The `screenshots/`, `docs/` and `tests/`
   folders are documentation and don't need to be uploaded.
2. Edit `public_html/index.php` and set:
   ```php
   $appRoot = '/home/USERNAME/wellness_app';
   ```
   (replace the `getenv(...)` line, or set `SetEnv WELLNESS_APP_ROOT /home/USERNAME/wellness_app` in `.htaccess`).
3. In `config/config.php` set `'paths' => ['public' => '/home/USERNAME/public_html']` so uploads go to the web root.

**Fallback** (if everything must sit inside `public_html`): upload the whole `wellness/` folder to `public_html/`;
the root `.htaccess` routes requests into `public/` and blocks `app/`, `config/`, `storage/` etc. Each private
folder also has its own `Require all denied`. The split layout above is still strongly preferred.

## 3. Database

1. cPanel → **MySQL® Databases**: create a database (e.g. `USERNAME_wellness`) and a user with a strong password;
   add the user to the database with **ALL PRIVILEGES**.
2. Import the schema — either:
   - **phpMyAdmin** → select the database → **Import** → choose `database/install.sql` → Go; or
   - **Terminal/SSH**: `php ~/wellness_app/cli/migrate.php`
3. Future updates ship as new files in `database/migrations/`. Run `php cli/migrate.php`, or import only the new
   files in phpMyAdmin and add their version names to `schema_migrations`.

## 4. Configuration

Copy `config/config.example.php` → `config/config.php` and fill in:

| Key | Value |
|---|---|
| `app.env` / `app.debug` | `production` / `false` |
| `app.url` | `https://www.yourdomain.ca` (no trailing slash; must match how the site is visited) |
| `app.timezone` | `Pacific/Auckland` (covers all of New Zealand; daylight saving is automatic) |
| `app.force_https` | `true` once SSL works |
| `app.secret` | 64 random hex chars: `php -r "echo bin2hex(random_bytes(32));"` — **never change after launch** (it signs clients' booking links) |
| `app.setup_key` | a random value, only while creating the first admin |
| `db.*` | database host (usually `localhost`), name, user, password |
| `mail.*` | see §6 |

Permissions: folders `755`, files `644`, `config/config.php` `600` (or `640`). `storage/` and `public_html/uploads/`
must be writable by PHP (`755` is normally enough on cPanel because PHP runs as your user).

## 5. First admin account

- **With Terminal/SSH:** `php ~/wellness_app/cli/create-admin.php you@yourdomain.ca "Your Name" owner`
- **Without SSH:** set `app.setup_key`, visit `https://yourdomain.ca/setup`, enter the key and create the owner
  account. The page disables itself once an admin exists. Then **blank `setup_key`** in the config.

Sign in at `/admin`. Add further users under **Admin users** (roles: owner, admin, editor).

## 6. Email (SMTP)

Set in `config/config.php` (never in the database):

| Provider | host | port | encryption |
|---|---|---|---|
| GoDaddy Workspace email | `smtpout.secureserver.net` | 465 | `ssl` |
| Microsoft 365 (GoDaddy) | `smtp.office365.com` | 587 | `tls` |
| Postmark / Brevo / Mailgun | provider's SMTP host | 587 | `tls` |

- `from_email` must be an address on your domain that the account may send from.
- Add the provider's **SPF** and **DKIM** DNS records (and a DMARC record) so emails don't land in spam.
- Test: Admin → Email templates → any template → **Send test to me**; check Admin → Notification log.
- If SMTP is blocked on your plan, `'driver' => 'mail'` uses GoDaddy's local relay (less reliable).

## 6b. Online payments (Stripe & PayPal)

Follow [PAYMENTS.md](PAYMENTS.md): add the Stripe and PayPal keys and webhook secrets to `config/config.php`,
create the webhooks pointing at `https://YOUR-DOMAIN/webhooks/stripe` and `/webhooks/paypal`, then turn payments on
in Admin → Settings → Payments. Test with test/sandbox keys before switching to live keys.

## 7. Cron (reminders & housekeeping)

cPanel → **Cron Jobs** → every 15 minutes:
```
*/15 * * * * /usr/local/bin/php /home/USERNAME/wellness_app/cli/cron.php >/dev/null 2>&1
```
It sends appointment reminders (Booking rules → reminder hours), marks past events completed, cancels abandoned
online checkouts and purges
expired rate-limit rows, old reset tokens and notification logs older than 18 months.
(Check the PHP path with `which php` in Terminal; GoDaddy often uses `/usr/local/bin/php` or `/opt/cpanel/ea-php82/root/usr/bin/php`.)

## 8. Post-deploy checks

- `https://yourdomain.ca/` loads over HTTPS; `http://` redirects.
- `https://yourdomain.ca/config/config.php`, `/storage/logs/`, `/app/` return **403/404**.
- `https://yourdomain.ca/uploads/` shows no directory listing.
- Submit a test booking and contact message; confirm both emails arrive.
- `https://yourdomain.ca/sitemap.xml` and `/robots.txt` respond; submit the sitemap in Google Search Console.

## 9. Backups

- **Database:** cPanel → Backup → *Download a MySQL Database Backup* weekly, or schedule:
  ```
  0 3 * * * mysqldump --single-transaction -u DBUSER -p'DBPASS' DBNAME | gzip > /home/USERNAME/backups/db-$(date +\%F).sql.gz
  ```
  (prefer a `~/.my.cnf` with credentials, `chmod 600`, instead of a password in the crontab). Keep 30 days;
  copy off the server monthly.
- **Files:** back up `public_html/uploads/` and `config/config.php` (store the config copy securely — it holds secrets).
- **Restore test:** at least once, import a backup into a spare database to confirm it works.

## 10. Maintenance

- Keep PHP on a supported version (update in cPanel; re-run the test suite locally first).
- Review `storage/logs/app-YYYY-MM.log` and the Notification log monthly for errors or failed emails.
- Remove placeholder content before launch; review policies yearly.
- Rotate admin passwords if a device is lost; disable users who leave.
- Deploy updates: upload changed files (not `config/config.php` or `uploads/`), then run new migrations.
- Bootstrap is vendored in `public/assets/vendor/bootstrap/` (5.3.3); update by replacing those two files.
