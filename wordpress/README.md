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
| `tests/acceptance.mjs` | Acceptance test in a real browser, for a local throwaway installation only |

The test needs a local WordPress at `http://localhost:8090`, an SMTP catcher that writes one JSON
line per email, and these variables: `MAILS`, `DB` (database command line), `CRON` (path to cron.php), `WP_PASS`.
