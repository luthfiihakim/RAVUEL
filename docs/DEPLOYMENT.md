# Deployment overview

RAVUEL is a standard Laravel 12 application. It needs PHP 8.2+, a MariaDB/MySQL database and a web server that serves the `public/` directory. It does not need a queue worker, a scheduler or Redis: delay and ETA are evaluated when tracking events and ETA changes are saved, notifications are stored in the database, and sessions and cache can use the database or files.

Two free-hosting paths are prepared. Free-tier terms change, so confirm the current limits on the provider's site before you start.

| | Oracle Cloud Always Free (VM) | InfinityFree (shared hosting) |
|---|---|---|
| Guide | [`DEPLOY_ORACLE.md`](DEPLOY_ORACLE.md) | [`DEPLOY_INFINITYFREE.md`](DEPLOY_INFINITYFREE.md) |
| Card needed | Yes, a regular credit/debit card for verification (prepaid and virtual cards are not accepted, according to Oracle's FAQ) | No |
| SSH, composer, artisan | Yes | No: build on your PC, upload files, import SQL |
| Database | MariaDB installed on the VM | MySQL database from the control panel, imported with phpMyAdmin |
| HTTPS | Let's Encrypt, automated by `deploy/oracle-setup.sh` | Free SSL from the host |
| Domain | Your own, or a free dynamic-DNS name | Free subdomain from the host |
| Effort | One script, about 30 minutes | Build script plus manual upload |
| Best for | A real, fully working deployment | A quick public demo |
| Server-side calls to Open-Meteo (weather, place search) | Work | Not verified on this host; if outbound requests are blocked the app returns a clear error for those two features and everything else keeps working |

Recommendation: use the VM if you can pass the card verification, otherwise use InfinityFree.

## Production settings

Start from `.env.production.example`.

| Variable | Production value | Why |
|---|---|---|
| `APP_ENV` | `production` | enables strict password rules and production behaviour |
| `APP_DEBUG` | `false` | never show stack traces publicly |
| `APP_URL` | `https://your-domain` | correct links and CORS |
| `APP_KEY` | generated | `php artisan key:generate --show` |
| `DB_*` | from your host | database credentials |
| `SESSION_SECURE_COOKIE` | `true` | cookies only over HTTPS |
| `FORCE_HTTPS` | `true` | generated URLs use https |
| `SECURITY_HSTS` | `true` | HSTS header over HTTPS |
| `CSP_MODE` | `enforce` | block anything the policy does not allow |
| `CORS_ALLOWED_ORIGINS` | your own origin | no wildcard |
| `API_TOKEN_TTL_MINUTES` | `10080` | tokens expire after 7 days |
| `TRUSTED_PROXIES` | empty, or your proxy address | only if behind a proxy or load balancer |

Run `php artisan config:cache`, `route:cache` and `view:cache` after every change to `.env` on a server where artisan is available.

## Before the site becomes public

1. Replace the seeded demo password: `php artisan ravuel:demo-passwords "a-long-unique-passphrase"` (the Oracle script does this for you and prints the password once).
2. `APP_DEBUG=false` and `APP_ENV=production`.
3. HTTPS works and HTTP redirects to it.
4. `.env`, `storage/` and `vendor/` are not reachable from the browser (open `https://your-domain/.env`, it must not download).
5. Registration creates customers only. Decide whether public registration should stay open for the demo.
6. Make a database backup (Oracle guide shows a nightly `mysqldump`; on shared hosting export from phpMyAdmin).

## Smoke test after deployment

- `https://your-domain/up` returns 200.
- Log in as admin, open Dashboard (charts render), Shipments, Map, Audit log.
- Create a shipment, add a tracking event, change the ETA to trigger a delay, open an exception and resolve it.
- Log in as the customer and check that only their own shipments show.
- API: `POST /api/login` returns a token and `expires_at`; `GET /api/shipments` with the token works; without it returns JSON 401.
- Browser console on every page: no CSP "Refused to ..." messages.
- Response headers contain `Content-Security-Policy`, `X-Frame-Options`, `Strict-Transport-Security`.

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| HTTP 500 and blank page | Look at `storage/logs/laravel.log`. Usual causes: wrong `.env` values, missing `APP_KEY`, `storage/` or `bootstrap/cache/` not writable, PHP older than 8.2 |
| "No application encryption key" | `APP_KEY` empty in `.env` |
| Page unstyled, no charts | `public/build` missing: run `npm run build` and upload the `build/` folder; on the VM rebuild with `npm run build` |
| 419 Page expired on login | Cookies blocked: check `SESSION_SECURE_COOKIE` is only `true` when the site really uses HTTPS, and `APP_URL` matches the address in the browser |
| Mixed content warnings | `APP_URL` must be `https://...` and `FORCE_HTTPS=true` |
| Console shows "Refused to ... Content Security Policy" | An external host used by a new feature is missing from `config/security.php`; switch `CSP_MODE=report-only` temporarily to find which one |
| Weather or place search returns 503 | The host blocks outbound requests or Open-Meteo is unreachable; the rest of the app is unaffected |
| Database connection refused | Wrong `DB_HOST` (shared hosts use a hostname such as `sqlXXX...`, not `127.0.0.1`) |
