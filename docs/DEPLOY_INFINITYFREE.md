# Deploy to InfinityFree (shared hosting, no card)

InfinityFree is shared hosting without SSH, so you cannot run `composer`, `npm` or `php artisan` on the server. Instead you build a ready-to-upload package on your PC with `deploy/build-shared-hosting.ps1` and import the database as a SQL file.

What to know first (from InfinityFree's own forum and announcements, check again before you start):

- Free hosting runs PHP 8.3, which Laravel 12 supports.
- No shell or artisan, no symlinks, no cron or queue workers, no Redis. RAVUEL needs none of these.
- The database host is not `localhost`, use the hostname shown in the control panel.
- PHP files larger than 1 MB can be silently dropped when uploaded through the web file manager, and the number of files (inodes) is limited. Use FTP and keep `vendor/` without dev packages (the script does this).
- Outgoing requests from free hosting may be restricted. Weather and place search call Open-Meteo from the server; if they fail the app shows a clear error for those features only.
- Free hosts commonly add an anti-bot check for non-browser clients, which can block Postman or `curl` against the API on a free subdomain. Verify with your own account; if it blocks you, demonstrate the API locally.

## 1. Create the hosting account and the database

1. Sign up, create a hosting account and choose a free subdomain (for example `ravuel.infinityfreeapp.com`). Wait until the account is active.
2. Control panel, MySQL Databases: create a database. Write down the **database name**, **user**, **password** and **host** (something like `sql123.infinityfree.com`).
3. Control panel, SSL: install the free certificate for the subdomain, and confirm `https://` opens.

## 2. Prepare the database file on your PC

This recreates the local database with fresh demo data and a strong password. It wipes your local database, so use it only if it contains demo data (otherwise point `DB_DATABASE` to a spare database first).

```powershell
php artisan migrate:fresh --seed
php artisan ravuel:demo-passwords "a-long-unique-passphrase"
C:\xampp\mysql\bin\mysqldump.exe -u root --single-transaction --no-tablespaces cargotrace > ravuel.sql
```

Remember the passphrase, it is the password of every demo account on the public site.

## 3. Create `.env.production`

Copy `.env.production.example` to `.env.production` in the project root and set:

```
APP_NAME=RAVUEL
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ravuel.infinityfreeapp.com
APP_KEY=              # paste the output of: php artisan key:generate --show

DB_CONNECTION=mysql
DB_HOST=sql123.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_00000000_ravuel
DB_USERNAME=if0_00000000
DB_PASSWORD=your-panel-password

SESSION_DRIVER=file
CACHE_STORE=file
SESSION_SECURE_COOKIE=true
FORCE_HTTPS=true
SECURITY_HSTS=false
CSP_MODE=enforce
CORS_ALLOWED_ORIGINS=https://ravuel.infinityfreeapp.com
```

`SECURITY_HSTS=false` is the safe choice on shared hosting where the HTTPS termination is outside your control. Turn it on once you are sure HTTPS works for every page.

## 4. Build the package

```powershell
powershell -ExecutionPolicy Bypass -File deploy\build-shared-hosting.ps1
```

The script copies the project to a temporary folder, runs `composer install --no-dev` and `npm ci && npm run build` there (your working copy and dev packages are untouched), and creates `deploy-package/`:

```
deploy-package/
  ravuel-app.zip       application, assets, index.php (about a few MB)
  ravuel-vendor.zip    vendor/ (production dependencies)
  htdocs/              the same files unzipped, for FTP
```

Layout on the server: `htdocs/index.php` and `htdocs/build/` are the public files, the application lives in `htdocs/ravuel/` which contains a `.htaccess` that denies all web access (it holds `.env`).

## 5. Upload

Preferred: FTP (FileZilla) with the host, user and password from the control panel. Upload the **contents** of `deploy-package/htdocs/` into the server's `htdocs/`.

Alternative: the web File Manager. Upload `ravuel-app.zip` and `ravuel-vendor.zip` into `htdocs/`, extract both there, then delete the zips. If the vendor zip is too large for the upload limit, use FTP.

Delete the placeholder `index2.html` or similar default files in `htdocs/`.

## 6. Import the database

Control panel, phpMyAdmin, select your database, Import, choose `ravuel.sql`. If the file is too large for the form, split it or import the big tables separately.

## 7. Verify

Open `https://your-subdomain/up` (200), then log in with `admin@cargotrace.test` and your passphrase. Run the smoke test from [`DEPLOYMENT.md`](DEPLOYMENT.md#smoke-test-after-deployment).

Quick check that private files are protected: `https://your-subdomain/ravuel/.env` must show "403 Forbidden", never the file.

## Updating

Change code locally, run the build script again and upload only what changed (usually `ravuel-app.zip`; re-upload the vendor zip only if dependencies changed). For new migrations, print the SQL locally and run it in phpMyAdmin:

```powershell
php artisan migrate --pretend
```

## Troubleshooting

| Symptom | Fix |
|---|---|
| 500 error | Set `APP_DEBUG=true` temporarily in `htdocs/ravuel/.env`, reload, read the message, then set it back to `false`. Check `htdocs/ravuel/storage/logs/laravel.log` |
| "Class ... not found" or missing vendor files | The vendor upload was incomplete (files over 1 MB dropped or timeout). Re-upload `ravuel/vendor` through FTP |
| Page without styles | `htdocs/build/` is missing or `APP_URL` is wrong |
| "SQLSTATE ... Access denied" | Database name, user, password or host copied wrongly, the user is `if0_...` not your email |
| Redirect loop or 419 | `APP_URL` must match the exact address (https) you open; clear cookies and retry |
