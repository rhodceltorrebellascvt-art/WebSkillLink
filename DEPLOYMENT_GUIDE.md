# SkillLink free public deployment — alwaysdata + Gmail SMTP

This guide targets an **academic, non-commercial student demonstration** and an initial **₱0/month** setup. Provider free-tier policies can change. Free hosting is not a substitute for production support or uptime guarantees. Keep the system non-commercial while on the free plan.

## 0. Prerequisites and what is *not* included

- Your own free **alwaysdata** hosting account (`https://www.alwaysdata.com/`).
- Your own sender Gmail account, with **2-Step Verification** and eligible **App Password** access, or a compatible free provider/hosting SMTP account.
- A real mailbox to test email receipt (can be a second address).
- No credit card is required to pay for this project, **but** an alwaysdata account without a saved payment method may have restricted outgoing SMTP usage, even on its free plan. A credit card on file is not itself a usage charge, but you do not need to add one just to follow this guide. Test Gmail SMTP separately.
- The Composer dependency **PHPMailer** is installed on the server. It is not shipped inside this ZIP.
- You must perform account signup, DNS/hosting settings, SMTP credential entry and final live tests yourself; the code package cannot automatically obtain these credentials or deploy itself.

Official documentation:
- Free plan: https://help.alwaysdata.com/en/docs/admin-billing/billing/public-cloud-prices/
- PHP extensions: https://help.alwaysdata.com/en/docs/web-hosting/languages/php/extensions/
- PHP site settings: https://help.alwaysdata.com/en/docs/web-hosting/languages/php/configuration/
- Composer already provided: https://help.alwaysdata.com/en/docs/web-hosting/languages/php/packages/
- Restricted-mode caveats: https://help.alwaysdata.com/en/docs/admin-billing/profile/restricted-mode/
- Google app passwords: https://support.google.com/accounts/answer/185833

## 1. Create a public PHP website

1. Sign up for **alwaysdata Free** and select an available account name, e.g. `youraccount`. Your public website can use `https://youraccount.alwaysdata.net`.
2. Upload the **entire `SkillLink_Project` folder** by SFTP or SSH into a private folder under the account, for example `/home/youraccount/www/skilllink/`. This should contain `public`, `src`, `database`, `scripts`, `composer.json`, `.env` and other project files.
3. Under alwaysdata Admin → **Web → Sites**, configure your PHP website to serve `/home/youraccount/www/skilllink/public` as the **site root**. Do not point it to `/home/youraccount/www/skilllink` itself or expose `.env`, the database or source code.
4. Enable HTTPS for the site (the free alwaysdata.net hostname supports platform TLS). Always visit the `https://` address.
5. Choose a supported PHP version 8.1 or newer, preferably PHP 8.2/8.3/8.4, in Environment → PHP.

### Important: SQLite PHP extension

Alwaysdata's documented default PHP configuration may not list `pdo_sqlite` among preloaded modules. Over SSH, check:

```sh
php -v
php -m | grep -Ei 'sqlite|openssl'
php -r 'echo extension_loaded("pdo_sqlite") ? "PDO_SQLITE available\n" : "PDO_SQLITE missing\n";'
```

If missing, check that the chosen PHP version includes `pdo_sqlite.so` using the official **Installing a PHP Extension** guide, then add the following directive in the alwaysdata PHP configuration if available:

```ini
extension = pdo_sqlite.so
```

Check both **CLI and website PHP**. If the host cannot make `pdo_sqlite` available, the SQLite build **cannot run on that host**; do not publish a broken version. Keep this deployment prerequisite unresolved until confirmed.

## 2. Install the PHPMailer dependency

Open the alwaysdata SSH Shell, change to your app root and run:

```sh
cd /home/youraccount/www/skilllink
composer install --no-dev --prefer-dist --optimize-autoloader
```

Composer is available on alwaysdata according to its documentation. This generates the private `vendor/` directory and installs PHPMailer. If Composer reports that `ext-pdo_sqlite` is missing, fix the PHP extension first. Do not bypass the missing requirement with `--ignore-platform-reqs`.

## 3. Create secure production configuration

Copy `.env.example` to a new `.env` in the **app root** (alongside `composer.json`), not inside `public/`.

```ini
APP_ENV=production
APP_URL=https://youraccount.alwaysdata.net
MAIL_TRANSPORT=smtp
MAIL_FROM=your-dedicated-gmail@gmail.com
MAIL_FROM_NAME=SkillLink
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USER=your-dedicated-gmail@gmail.com
SMTP_PASS=YOUR_APP_PASSWORD_WITHOUT_SPACES
```

Create an eligible Google App Password while logged into a dedicated Gmail sender account and after enabling two-step verification. Do **not** use your regular Gmail sign-in password. Some educational/managed Gmail accounts do not permit App Passwords. Store the actual credentials privately in `.env`; never commit them or send them in chat. Recommended permissions:

```sh
chmod 600 .env
```

**Why mail requires live testing:** Gmail/hosting may reject connections, restrict volumes, filter mail as spam, or require you to complete Google security checks. We cannot guarantee inbox delivery solely from code.

### Backup mail transport

If outbound Gmail SMTP is blocked, a **configurable** alternative is:

- Use another provider's authenticated SMTP by changing `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` and `MAIL_FROM`; the code remains the same. This requires an account with usable sending rights.
- Or set `MAIL_TRANSPORT=php_mail` to use the hosting server's PHP `mail()` **only if hosting confirms it works and delivers to real inboxes**. Configure a sender mailbox allowed by the host. Alwaysdata restricted free accounts may limit outgoing mail. `mail()` returning success alone does not prove delivery.

`MAIL_TRANSPORT=log` is **only allowed in APP_ENV=local**. It never activates accounts by itself; links must still be clicked. The production app refuses to use it.

Brevo is **not assumed** to provide a no-domain fallback: its domain authentication requirements may demand a domain you own, so it is not a guaranteed zero-cost option.

## 4. Initialize an empty database

With the site files and .env in place:

```sh
cd /home/youraccount/www/skilllink
php scripts/init.php
php scripts/check-environment.php
```

`init.php` creates the SQLite schema and **does not seed any users, jobs or availability posts**. The database is `/home/youraccount/www/skilllink/database/skilllink.sqlite` and must remain outside the public web root. The account's PHP process needs write permission for both `database/` and the SQLite file (SQLite can create temporary journal files).

**For upgrades from the old zip:** Back up `database/skilllink.sqlite` first and run `php scripts/migrate.php` instead of replacing it. The migrator adds new columns and tables without deleting existing records. Existing old accounts will be **unverified**, so their owners must verify email to log back in. Never upload an old or test database over the live one.

## 5. Verify the first real member and administrator

1. Visit `https://youraccount.alwaysdata.net` from a browser not logged into your server.
2. Register with your real mailbox and a strong password. The site should **not** log you in before verification.
3. Check inbox/spam; click the real HTTPS verification link; then sign in.
4. After that account is verified, in SSH run:

```sh
php scripts/make-admin.php your-verified-email@example.com
```

5. Refresh the site and use the Admin navigation to hide/restore a test listing with a moderation reason.

**No default administrator is created.** Only an authorized person with CLI access can promote an existing verified account.

## 6. End-to-end acceptance testing

Run the server-side workflow tests:

```sh
php tests/test-workflows.php
```

Then follow `tests/TEST_PLAN.md` for real public browser/SMTP verification, duplicate email testing, booking conflicts, messaging permissions, admin moderation and data persistence. Use a second real email address to test client/worker interactions. Do not call the project fully deployed until email verification and public access are independently confirmed.

## 7. Backups, security and updates

- Back up `database/skilllink.sqlite` before upgrading; prefer a consistent SQLite backup or perform it while the site is offline. Never overwrite the database with an empty copy.
- Keep `.env`, `src`, `scripts`, `database`, `storage` and `vendor` outside `public/`.
- Check for updates to PHPMailer and patch PHP dependencies with `composer update` only after a backup and testing.
- `APP_ENV=production` sets secure session cookies and forbids local email logging. Maintain HTTPS.
- The project includes no online payment system, background checks, account identity verification or production SLA. An email-verified address does **not** prove real-world identity.
- The alwaysdata Free terms prohibit commercial/lucrative use. A public academic demo is different from running a commercial marketplace; move to an appropriate plan before real paid service operations.

## Troubleshooting

| Symptom | Check |
|---|---|
| `PDO_SQLITE unavailable` | Enable the appropriate SQLite PDO extension for both website and CLI PHP. |
| `Database is not initialized` | Run `php scripts/init.php` from the app root. |
| Registration works but no email arrives | Ensure `composer install` completed, SMTP settings are valid, Gmail App Password works and the host allows outbound connections. Inspect private PHP error logs (never log SMTP passwords). |
| Email link opens localhost | Set `APP_URL` to your **public HTTPS** URL in `.env` and resend verification. |
| Website exposes `schema.sql` or `.env` | Site document root is wrong. Stop the site immediately and point it to `public/`. |
| Account cannot log in after migration | Existing accounts require email verification; use the resend form. |
| Admin link missing | Account must be verified; then run the CLI make-admin command for that email. |
| A hidden listing still appears to owner | This is intentional: owners and admins can see hidden posts with a warning; public users cannot. |
| `Too many attempts` | Registration/resend and login are rate-limited. Try later rather than bypassing the protection. |

**Deployment status on delivery:** Source package prepared; hosting account setup, SMTP configuration and live end-to-end tests are intentionally not represented as completed.
