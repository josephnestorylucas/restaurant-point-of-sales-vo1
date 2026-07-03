# Production Deployment — Namecheap Shared Hosting (cPanel) + Domain + HTTPS

This is the go-live runbook for **Restaurant POS Pro (version01)** on Namecheap
shared hosting. It assumes a real domain and full HTTPS via cPanel AutoSSL.

> **Key facts about this build**
> - The front-end bundle (`public/js/app.js`) is already patched — **no license
>   screen**. Don't run any "vendor update" that overwrites `public/js/app.js`,
>   or the license gate returns. Re-apply the patch if you ever replace it.
> - Compression + caching + HTTPS redirect + security headers are already in
>   [`public/.htaccess`](public/.htaccess). No server-level config needed — shared
>   Apache reads `.htaccess`.
> - Replace every `yourdomain.com` / `<placeholder>` below with real values.

---

## 0. Prerequisites (in cPanel)

1. **PHP version:** cPanel → **Select PHP Version** (or MultiPHP Manager) → set
   **PHP 8.1 or 8.2**. Enable these extensions (tick the checkboxes):
   `pdo`, `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `json`, `curl`, `xml`,
   `zip`, `gd`, `iconv`, `simplexml`, `xmlreader`, `zlib`.
2. **AutoSSL / HTTPS:** cPanel → **SSL/TLS Status** → run **AutoSSL** for the
   domain so a certificate is issued (Namecheap issues Sectigo/Let's Encrypt free).
3. Decide whether you have **SSH access** (cPanel → *Manage Shell* / *SSH Access*).
   - **Yes →** use **Path A** (manual, cleanest).
   - **No →**  use **Path B** (built-in web installer).

---

## 1. Directory layout (never expose the app in the web root)

The document root must point at the app's **`public/`** folder; everything else
stays above the web root.

### Option A (preferred) — set the document root to `public/`
Upload the whole project to `~/restopos` (i.e. `/home/<cpaneluser>/restopos`), then
cPanel → **Domains** → your domain → **Document Root** → set to:
```
/home/<cpaneluser>/restopos/public
```
Nothing else to change. `install.php`, `storage:link` and asset paths all work
as-is.

### Option B (fallback) — if the document root is locked to `public_html`
1. Upload the project to `~/restopos` (above `public_html`).
2. Move the **contents of `restopos/public/`** into `public_html/`.
3. Edit `public_html/index.php` — repoint the two require paths:
   ```php
   require __DIR__.'/../restopos/vendor/autoload.php';
   $app = require_once __DIR__.'/../restopos/bootstrap/app.php';
   ```
4. Do the same in `public_html/install.php` (if using Path B) — its two requires
   become `__DIR__.'/../restopos/...'`.
5. Storage symlink must live in the web root — see step 6.

---

## 2. Upload the package

Zip the project locally and upload via cPanel **File Manager** (or SFTP), then
extract on the server. **Exclude** these from the upload:

```
.git/                     node_modules/            storage/logs/*.log
.env                      storage/installed        storage/framework/cache/data/*
app.js.original-backup    *.licbak                 bootstrap/cache/*.php
```

- Excluding `storage/installed` ensures the web installer (Path B) will run.
- Excluding `bootstrap/cache/*.php` avoids shipping stale, machine-specific caches.
- **`vendor/`**: keep it in the zip if you have no SSH; if you have SSH+Composer,
  omit it and run `composer install` on the server (step 3, Path A).

---

## 3. Database + app boot

Create the DB first: cPanel → **MySQL Databases** → create a database and a user,
**add the user to the database with ALL PRIVILEGES**. Note the *prefixed* names
(e.g. `cpuser_restopos`, `cpuser_dbuser`).

### Path A — SSH (recommended)
```bash
cd ~/restopos
cp .env.production.example .env          # then edit .env: fill DB_*, APP_URL, mail, etc.
composer install --no-dev --optimize-autoloader   # skip if you uploaded vendor/
php artisan key:generate         # writes a fresh APP_KEY
php artisan migrate --seed --force
php artisan storage:link
php artisan config:cache
php artisan view:cache
php artisan event:cache
# NOTE: `php artisan route:cache` will FAIL because of the /opt closure route.
#        Either skip it, or remove the /opt route from routes/web.php first.
```
Default seeded admin: **admin@admin.com / 12345678** — change it immediately.

### Path B — no SSH, use the web installer
1. Make sure `.env` and `storage/installed` are **not** on the server yet.
2. Visit **`https://yourdomain.com/install.php`**.
3. Enter the cPanel DB host (`localhost`), name, user, password. The installer
   runs migrations + seeders, generates `APP_KEY`, creates the storage symlink,
   and then removes itself.
4. **Immediately harden `.env`** (File Manager → edit `~/restopos/.env`), matching
   [`.env.production.example`](.env.production.example):
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com
   SESSION_SECURE_COOKIE=true
   SANCTUM_STATEFUL_DOMAINS=yourdomain.com
   LOG_LEVEL=error
   ```
5. Rebuild caches: visit **`https://yourdomain.com/opt`** once (this app's built-in
   cache-clear+rebuild route), then see the security note in step 7 about that route.

---

## 4. HTTPS

- HTTP→HTTPS redirect, HSTS, and security headers are already in `public/.htaccess`
  and activate automatically once AutoSSL is live. The redirect **skips**
  `localhost`/`127.0.0.1`/`*.local`, so it only affects the real domain.
- Set `APP_URL=https://yourdomain.com` so generated links/assets are HTTPS.
- Keep `APP_HTTPS=false` (the `.htaccess` redirect already forces TLS; enabling the
  PHP-level `ForceHttps` too can cause a redirect loop behind some proxies).
- If you later put **Cloudflare** in front, set its SSL mode to **Full (strict)**
  and uncomment `TrustProxies` in `app/Http/Kernel.php` so `$request->secure()`
  reads `X-Forwarded-Proto` correctly.

---

## 5. Verify (from a browser + curl)

```bash
curl -I https://yourdomain.com/js/app.js
```
Expect: `HTTP/2 200`, `content-encoding: gzip`, `cache-control: public, max-age=31536000, immutable`.

Then in the browser: `http://yourdomain.com` must 301 → `https://`, the login page
loads (no license screen), and you can log in.

---

## 6. Storage / uploads

- Path A / Option A: `php artisan storage:link` already made `public/storage`.
- Option B (split layout): create the symlink in the web root manually —
  ```bash
  ln -s ~/restopos/storage/app/public ~/public_html/storage
  ```
  If you have no SSH and File Manager can't symlink, set `BYPASS_STORAGE_LINKAGE`
  to any non-empty value in `.env` and copy `storage/app/public` into
  `public_html/storage` after each media change (or use the cPanel cron to rsync).
- Ensure `storage/` and `bootstrap/cache/` are writable (cPanel default `755`/`775`
  is usually fine; the app also chmods them during install).

---

## 7. Post-deploy security cleanup

- [ ] `APP_DEBUG=false` and `APP_ENV=production` in `.env` (leaks stack traces otherwise).
- [ ] `install.php`, `install.blade.php`, `LocalValetDriver.php` removed. Path B
      removes them automatically once installed; with Path A, delete
      `public/install.php` and `resources/views/install.blade.php` manually.
- [ ] The **`/opt` route** (in `routes/web.php`) clears+rebuilds caches with **no
      authentication** — handy without SSH, but a mild abuse vector. Before go-live
      either **delete it**, or rename it to an unguessable path. (Deleting it also
      unblocks `php artisan route:cache`.)
- [ ] `app.js.original-backup`, `*.licbak` not uploaded (they're in `.gitignore`).
- [ ] `.env` returns HTTP 403 (already enforced by `.htaccess`): `curl -I https://yourdomain.com/.env`.
- [ ] Changed the default `admin@admin.com / 12345678` credentials.

---

## 8. Updating later

1. Put the site in maintenance: `php artisan down` (or hit `/opt` after upload).
2. Upload changed files (**preserve** the patched `public/js/app.js` and your `.env`).
3. `php artisan migrate --force` then rebuild caches (`config:cache`, `view:cache`,
   `event:cache`) — or visit `/opt`.
4. `php artisan up`.

---

## 9. Troubleshooting

| Symptom | Fix |
|---|---|
| Redirect loop | Set `APP_HTTPS=false`; if behind Cloudflare, SSL mode **Full (strict)** + enable `TrustProxies`. |
| HTTP 500, blank page | Check `storage/logs/laravel.log`; usually missing `APP_KEY` (run `key:generate`) or a stale cache (`php artisan config:clear`). |
| License screen appears | `public/js/app.js` was overwritten by an unpatched copy — re-apply the render-gate patch. |
| Mixed-content warnings | `APP_URL` must be `https://…`, then `php artisan config:cache`. |
| Assets 404 | Wrong document root — it must point at `public/` (step 1). |
| "Please provide a valid cache path" | `bootstrap/cache` / `storage/framework/*` not writable, or you shipped stale caches — clear and re-cache. |
| Uploaded images don't show | Storage symlink missing (step 6). |
