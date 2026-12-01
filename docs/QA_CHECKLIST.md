# Final QA and submission checklist

Tick every line before submitting. Run the checks on the deployed site where possible, not only locally.

## 1. Automated

- [ ] `php artisan test` is fully green
- [ ] GitHub Actions run (`tests` workflow) is green on the latest commit
- [ ] `composer audit` reports no known vulnerabilities
- [ ] `npm audit --omit=dev --audit-level=high` reports nothing
- [ ] `php artisan route:list` shows no unexpected public route

## 2. Functional, by role

Use the demo accounts from the README.

Admin
- [ ] Dashboard shows KPI cards, three charts and the scenario KPI table
- [ ] Create, edit and soft-delete a shipment
- [ ] Add a carrier and a location; "Find coordinates" fills latitude and longitude
- [ ] Edit a scenario threshold and see the delay rules change
- [ ] Audit log lists the actions above with old and new values, and cannot be edited

Operator
- [ ] Can create and edit shipments that are not delivered or cancelled
- [ ] Cannot delete shipments, cannot edit scenarios, cannot open the audit log (403)
- [ ] Can add tracking events, update ETA, open and progress exceptions

Customer
- [ ] Sees only their own shipments, tickers and notifications
- [ ] Opening another customer's shipment URL returns 403 or 404
- [ ] Cannot create or edit shipments
- [ ] Newly registered accounts are customers

## 3. Business rules

- [ ] Status flow: CREATED, BOOKED, PICKED_UP, IN_TRANSIT, DELIVERED; skipping a step is rejected with a clear message
- [ ] CANCELLED is possible only from CREATED or BOOKED; DELIVERED and CANCELLED are final
- [ ] A tracking event dated before the latest event is rejected; events cannot be edited or deleted
- [ ] Scenario A, B and C: set an ETA 13 h, 19 h and 25 h late. Each one crosses its own threshold (12, 18, 24 h) and the severity badge escalates LOW, MEDIUM, HIGH
- [ ] Delay escalation creates a notification for the customer, admins and operators, but not for the person who made the change
- [ ] Exception flow OPEN, INVESTIGATING, RESOLVED; resolving needs notes; a resolved exception cannot be reopened
- [ ] The primary exception type and KPI of each scenario are visible on the dashboard

## 4. REST API (Postman collection)

- [ ] `POST /api/login` returns a token and `expires_at`
- [ ] Shipments: list with filters, create, show, update, delete
- [ ] Tracking, ETA and exceptions endpoints work
- [ ] A request without a token returns JSON 401, a request for someone else's shipment returns 403 or 404, invalid data returns JSON 422
- [ ] Six logins in one minute return 429
- [ ] `GET /api/geocode` and `/api/shipments/{id}/weather` work, and fail with a JSON 503 when the network is off

## 5. Map and external API

- [ ] Shipment page shows planned route, travelled path and current position
- [ ] `/map` shows all active shipments, markers differ by shape and the legend matches
- [ ] Weather card appears; with the network disabled the page still loads and shows a notice
- [ ] Repeated weather requests are served from cache (see `docs/EXTERNAL_INTEGRATION.md`)

## 6. Security

- [ ] `APP_DEBUG=false` and `APP_ENV=production` on the public site
- [ ] `CSP_MODE=enforce` and the browser console is clean on every page (dashboard, shipments, detail, map, locations, forms, login)
- [ ] Response headers: `Content-Security-Policy`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Strict-Transport-Security`
- [ ] `https://your-domain/.env` and `/storage/logs/laravel.log` are not downloadable
- [ ] The demo password `password` no longer works on the public site
- [ ] Logout is a POST button and returns to the login page

## 7. Accessibility and design

- [ ] Whole app usable with the keyboard only (Tab order, visible focus, "Skip to content" link)
- [ ] Chrome DevTools, Rendering, Emulate vision deficiencies: protanopia, deuteranopia, tritanopia, achromatopsia. Status badges, severity bars, chart legends and map markers can still be told apart
- [ ] Layout works at 360 px width (hamburger menu, tables scroll, no horizontal page scroll)
- [ ] The ticker pauses on hover and with the pause button; no animation when the system asks for reduced motion
- [ ] Lighthouse accessibility score reviewed (aim for 90+)

## 8. Performance

- [ ] On the deployed site, page navigation is under 1 s (DevTools, Network, "Waiting for server response")
- [ ] Locally: OPcache enabled for the CLI, Xdebug disabled, project folder excluded from antivirus scans

## 9. Documentation and repository

- [ ] README renders correctly on GitHub and its commands work on a clean clone (`composer install`, `npm install`, `migrate --seed`)
- [ ] `docs/` is complete: ERD, API, external integration, audit and notifications, security, design, deployment
- [ ] Postman collection is committed and imports without errors
- [ ] No secrets in the repository: `.env` is ignored, `git log -p -S"APP_KEY=base64"` finds nothing
- [ ] Screenshots of the main pages are saved in `docs/screenshots/` (login, dashboard, shipments, shipment detail with map, exceptions, audit log, API in Postman)
- [ ] Commit history is tidy, with one commit per step

## 10. What to hand in

- [ ] Repository link
- [ ] Live URL and a demo account for each role with its password (send privately)
- [ ] Postman collection
- [ ] ERD and architecture description
- [ ] Short demo script: the three scenarios A, B and C, one delay escalation, one exception, one API call
- [ ] Mention that AI-assisted code generation was used, as the course allows
