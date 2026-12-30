# Production deploy via cPanel (shcp.com.sg, Vodien)

Package: `backups/prod-20261221/` (gitignored; built from staging on 2026-12-21, URLs already
rewritten to `https://shcp.com.sg`, indexing on, staging test email cleared). Verify with `shasum -a 256 -c SHA256SUMS`.

| File | Goes to |
|---|---|
| `wp-core.tar.gz` | `public_html/` (WordPress 7.1.5 core, no wp-content) |
| `plugins.tar.gz` | `public_html/wp-content/` (Elementor, PRO Elements, SCF, TablePress, Polylang, CF7, Simple Page Ordering) |
| `themes.tar.gz` | `public_html/wp-content/themes/` (hello-elementor) |
| `shcp-child.tar.gz` | `public_html/wp-content/themes/` (the real theme copy) |
| `uploads.tar.gz` | `public_html/wp-content/` (media; Elementor CSS regenerates) |
| `db.sql.gz` | phpMyAdmin > Import |
| `wp-config.php` | `public_html/` after filling the 4 DB values |
| `htaccess.txt` | `public_html/.htaccess` (rename) |

## Before you touch anything
1. The live site is an old static HTML site in `public_html`. cPanel > Backup (or File Manager > Compress `public_html`) and download the zip.
2. cPanel > MultiPHP Manager: set the domain to **PHP 8.3 or newer** (CF7 needs it). Check `memory_limit` >= 256M, `upload_max_filesize` >= 64M (MultiPHP INI Editor).
3. Decide: go live directly, or test first in a subfolder/subdomain (then the DB must be rewritten to that URL).

## Steps
1. **Database:** cPanel > MySQL Databases: create DB + user, add user with ALL PRIVILEGES. Note the prefixed names.
2. phpMyAdmin > select the DB > Import `db.sql.gz` (about 50 MB unpacked; if it times out, split by tables or ask Vodien to raise limits).
3. **Files:** File Manager > `public_html`: move the old site files into `public_html/old-site/` (or delete after backup). **Remove/rename the old `index.html`**, Apache serves it before `index.php`.
4. Upload each archive to its folder (table above) and Extract. Delete the archives after.
5. Edit `wp-config.php` (DB name, user, password), upload it to `public_html/`. Upload `htaccess.txt` as `.htaccess`.
6. Open https://shcp.com.sg/wp-login.php. The imported admin is `admin` with the staging password; set a new password at once (phpMyAdmin > wp_users, or "Lost password"), create the client's admin users, then delete or demote `admin`.
7. wp-admin: Settings > Permalinks > Save (flush rewrites). Elementor > Tools > Regenerate CSS & Data. Check Settings > Reading: "Discourage search engines" is off.
8. Email: add `SHCP_SMTP_HOST/USER/PASS` to `wp-config.php` (mailbox on the company domain, create it in cPanel > Email Accounts; set up SPF/DKIM via Email Deliverability), then wp-admin > Email: enter the business address. Send a test through the contact form.
9. SSL: cPanel > SSL/TLS Status > run AutoSSL; force HTTPS (add `RewriteCond %{HTTPS} off` redirect above the WordPress block in `.htaccess`).
10. Check: both languages (EN/ID), menus, an application page with spec tabs, hero slider, footer, contact form, mobile.

## Not done / decide
- Old static pages (their URLs) will 404 after the swap. Add 301 redirects if they rank.
- PRO Elements is the free substitute (see README). Confirm the client accepts it, or buy Elementor Pro.
- Form bot protection (CF7 Turnstile) and not echoing the visitor message in the auto-reply (see memory notes).
- Back up regularly: cPanel Backup Wizard or a plugin (UpdraftPlus) once live.
