# Security

## Threats and controls

| Threat | Control | Where |
|---|---|---|
| Broken access control, IDOR | Policies on every model, `visibleTo` scope for customers, role middleware, `Gate::authorize` in all API controllers | `app/Policies`, `Shipment::scopeVisibleTo` |
| Privilege escalation through mass assignment | `role`, `status`, `shipment_number`, `created_by`, `is_delayed` are not fillable; registration always creates a customer; Form Requests return validated fields only | models, `AuthController`, Form Requests |
| SQL injection | Eloquent bindings only, sort and filter whitelists, LIKE wildcards escaped | `Shipment::scopeApplyFilters`, `ShipmentFilterRequest` |
| XSS | Blade escaping everywhere, `@json` with hex flags for embedded data, DOM text nodes in map popups, CSP with per-request nonce | views, `SecurityHeaders` |
| Clickjacking, MIME sniffing, referrer leaks | `X-Frame-Options: DENY`, `frame-ancestors 'none'`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` | `SecurityHeaders` |
| Session theft | `HttpOnly`, `Secure` and `SameSite=Lax` cookies, HSTS, HTTPS redirect, `Cache-Control: no-store` for signed-in pages | `.env.production.example`, `SecurityHeaders` |
| CSRF | Laravel CSRF token on all web forms, bearer tokens on the API (no cookies) | Breeze, Sanctum |
| Brute force | Login throttle (web 5 attempts, API 5/min per email+IP), API 120/min, external lookups 30/min, web 240/min | `AppServiceProvider` |
| Stolen API token | Tokens expire (default 7 days), stored as SHA-256 hash, revoked on logout, never accepted in the query string | `AuthController`, Sanctum |
| Cross-origin abuse | CORS limited to configured origins, no credentials | `config/cors.php` |
| Weak passwords | Production: 10+ characters, mixed case, digits, not in known breaches | `AppServiceProvider` |
| Information leakage | `APP_DEBUG=false`, JSON error shape without traces on `/api/*`, API keys redacted from logs | `ApiErrorResponse`, `ExternalHttp` |
| Tampering and repudiation | Append-only tracking events and audit log, sign-in events logged | `AuditLogger`, `TrackingEvent` |
| Third-party outages | Timeouts, retries, cached fallback, `503` JSON | `ExternalHttp`, `WeatherService` |

## Content Security Policy

`CSP_MODE` accepts `report-only` (default, the browser only logs violations), `enforce` and `off`. Switch to `enforce` after opening every page once with the browser console open and seeing no "Content Security Policy" messages.

While the Vite dev server is running (`public/hot` exists) the policy also allows `http:` and `ws:` sources, because Vite may listen on an IPv6 address that CSP cannot express. This relaxation never applies in production, where no `hot` file exists.

Known trade-off: Alpine.js evaluates expressions, so `script-src` contains `'unsafe-eval'`. Inline scripts must carry `nonce="{{ $cspNonce ?? '' }}"`. External scripts are limited to `'self'` and `https://unpkg.com` (Leaflet, pinned with Subresource Integrity). Map tiles come from OpenStreetMap, fonts from fonts.bunny.net.

## Deployment checklist

1. Copy `.env.production.example` to `.env`, fill in `APP_KEY` (`php artisan key:generate`), database and domain. Never commit `.env`.
2. `APP_DEBUG=false`, `APP_ENV=production`, HTTPS certificate installed, `FORCE_HTTPS=true`.
3. Set `TRUSTED_PROXIES` when the host puts a reverse proxy in front of PHP (use the proxy IP, or `*` only if the server is not reachable directly).
4. Create a database user with only the privileges the app needs. Do not use `root`.
5. Change the demo passwords or run migrations without the demo seeder.
6. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan config:cache route:cache view:cache`.
7. Make only `storage` and `bootstrap/cache` writable. Point the web root at `public/`.
8. Run `composer audit` and `npm audit` before each release.
9. Check the response headers with `curl -I https://your-domain.example/login`.

## Reporting

Security issues can be reported privately to the maintainer; please do not open a public issue.
