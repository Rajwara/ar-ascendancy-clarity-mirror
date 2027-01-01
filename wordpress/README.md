# Clarity Mirror: the real system (WordPress plugin)

`clarity-mirror/` is one self-contained plugin for a separate WordPress installation on its own
subdomain. It takes over the whole front end. The Next.js project in this repository stays the
design reference. No other plugin, page builder, tracking or outside service is needed.

## Install

1. Create the subdomain with HTTPS and an empty WordPress (6.4 or newer, PHP 8.1 or newer, MySQL/MariaDB).
2. Make an encryption key: `openssl rand -base64 32`
3. Add to `wp-config.php`, above "That's all, stop editing":

   ```php
   define( 'CLARITY_MIRROR_KEY', '…' );            // or CLARITY_MIRROR_KEY_FILE with a path outside the web root
   define( 'CLARITY_MIRROR_SMTP_HOST', '…' );      // from the mail provider
   define( 'CLARITY_MIRROR_SMTP_PORT', 587 );      // 587 (STARTTLS) or 465 (SSL)
   define( 'CLARITY_MIRROR_SMTP_USER', 'office@ar-ascendancy.com' );
   define( 'CLARITY_MIRROR_SMTP_PASS', '…' );
   define( 'CLARITY_MIRROR_CRON_SECRET', '…' );    // only for the web address variant, at least 32 letters or digits
   define( 'DISALLOW_FILE_EDIT', true );
   ```

   **Keep a second copy of the key in a safe place, apart from the database backups. Without it every text is lost.**
4. Upload `clarity-mirror` to `wp-content/plugins/` and activate it. Delete all other plugins.
5. Cron job, once a day in the early morning, one of:
   - `php /path/to/wp-content/plugins/clarity-mirror/cron.php`
   - the address `https://<subdomain>/cron/<CLARITY_MIRROR_CRON_SECRET>`
6. In WordPress: Tools > Clarity Mirror. Every line of the check should show ✓. Create Alina's access there.
7. Alina opens her email, sets her password and scans the two-step code at `/studio/login`.

From then on the WordPress admin login also asks for the code from Alina's app, so nobody gets in
without her. Every admin login is listed in her Settings. If phone and recovery codes are both lost:
`define( 'CLARITY_MIRROR_RECOVERY', true );`, reset under Tools > Clarity Mirror, remove the line.

**Test phase only:** `define( 'CLARITY_MIRROR_TEST_LOGIN', true );` lets Alina into the studio with her password
alone. Nothing is deleted; without the line her code is asked for again. The WordPress admin login keeps asking
for it. Never use it with real clients: the setup check shows ✗ as long as it is there.

## Addresses

Clients: `/` · Alina: `/studio` · add `?lang=en` for English before signing in
(for the "Client Login" link on the English website).

## Rules built in

- Access closes on the end date at 0:00 Berlin time, with or without the daily job.
- The deletion date is fixed when access ends, because the email names it. Changing the period in
  Settings applies to accesses that end afterwards.
- Signed out after 30 minutes without activity, at the latest after 12 hours.
- Limit of the encryption: someone with full server access could decrypt. End-to-end is phase 2;
  stored texts carry a scheme prefix (`s1:`) so another scheme can be added beside it.

## Files

| Path | What |
| --- | --- |
| `clarity-mirror/languages/ui-*.php`, `defaults.php`, `icons.php`, `assets/clarity.css` | Generated 1:1 from the demo by `node wordpress/tools/port-demo.mjs` |
| `clarity-mirror/languages/extra.php` | Texts the demo does not have. New wording, needs approval |
| `clarity-mirror/includes/` | Encryption, tables, sessions, emails, daily job, screens |
| `clarity-mirror/assets/qrcode.js` | qrcode-generator 1.4.4, MIT licence |
| `local/docker-compose.yml` | Local test installation with a mailbox that catches every email |
| `tests/acceptance.mjs` | Acceptance test in a real browser, for a local throwaway installation only |

## Try it on your own computer

**With the Local app:** create a site, upload the zip under Plugins > Add New > Upload, activate it, open
Tools > Clarity Mirror, copy the key shown there into `app/public/wp-config.php`, reload, create
Alina's access. Emails land in Local under Tools > Mailpit. In the setup check, HTTPS, mail server, file editor
and the daily job stay ✗ on a computer; that is expected.

**With Docker:** `docker compose up -d` in `wordpress/local`, then http://localhost:8090 and the emails at
http://localhost:8025. WordPress login: `admin` / `local-test-only`. Remove everything: `docker compose down -v`.

The acceptance test runs against the Docker setup: `node wordpress/tests/acceptance.mjs` (needs Playwright).
It deletes all accounts in that installation. Passed with WordPress 7.2 and 6.4.3, MariaDB and MySQL 8.0.

If the upload is refused: the zip is 2.7 MB and some servers allow 2 MB. Raise `upload_max_filesize`, or
copy the folder `clarity-mirror` to `wp-content/plugins/`.

## Tell Alina at handover: apps for the two-step codes

Two-step verification is required for Alina and optional for clients (Settings).

- iPhone: the built-in "Passwords" app (German: "Passwörter") stores the codes, nothing to install.
- Android and other phones: "Google Authenticator" (free), or any other authenticator app.
