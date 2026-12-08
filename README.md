# RAVUEL

Shipment tracking and delay management platform built for the Web Programming 2 final project (UAS). The repository, database and local folder keep the working name **CargoTrace**; the product name shown in the interface is **RAVUEL**.

RAVUEL follows a shipment from booking to delivery: status transitions, an append-only tracking timeline, ETA and delay detection, exception handling, a live map, notifications, an audit log, a dashboard with KPIs, and a REST API.

## Contents

- [Features](#features)
- [Group scenarios](#group-scenarios)
- [Roles and permissions](#roles-and-permissions)
- [Tech stack](#tech-stack)
- [Quick start (local)](#quick-start-local)
- [Demo accounts](#demo-accounts)
- [Running the tests](#running-the-tests)
- [REST API](#rest-api)
- [Security](#security)
- [Accessibility and design](#accessibility-and-design)
- [Project structure](#project-structure)
- [Documentation](#documentation)
- [Deployment](#deployment)

## Features

- **Shipments**: create, edit, soft delete, items per shipment, carrier and origin/destination locations, search, filters (status, delay, carrier, scenario, arrival date range), sorting and pagination.
- **Status workflow** with enforced transitions: `CREATED` → `BOOKED` → `PICKED_UP` → `IN_TRANSIT` → `DELIVERED`, with `CANCELLED` allowed from `CREATED` and `BOOKED`. `DELIVERED` and `CANCELLED` are final.
- **Tracking timeline**: append-only events (events can never be edited or deleted), position updates, exception markers.
- **ETA and delay engine**: delay minutes and severity (`LOW` up to 6 h, `MEDIUM` up to the scenario threshold, `HIGH` above it) computed per scenario.
- **Exception management**: `OPEN` → `INVESTIGATING` → `RESOLVED`, resolution notes required, resolved exceptions are final.
- **Live map** (Leaflet + OpenStreetMap) with planned route, travelled path and current position, plus a fleet map of all active shipments.
- **External API integration** (Open-Meteo): place search for coordinates and weather at the current position, cached, with timeouts, retries and a stale-data fallback.
- **Dashboard**: KPI cards, charts (status, monthly volume, exceptions by type), KPI table per scenario, most delayed shipments. Charts are bundled, no external script.
- **Notifications** (database): delay escalation, exception opened/resolved, status changes.
- **Audit log**: immutable record of every create/update/delete and of sign-in events.
- **REST API** with Sanctum tokens (with expiry), API resources, rate limiting and a Postman collection.
- **Security hardening**: CSP with per-request nonce, security headers, CORS allowlist, rate limiting, policy-based authorization, strong password rules in production.

## Group scenarios

The brief defines three scenarios with different delay thresholds, routes, exception types and KPIs. RAVUEL implements all three side by side; each shipment belongs to one scenario.

| Scenario | Route | Delay threshold | Primary exception | Primary KPI |
|---|---|---|---|---|
| A | Southeast Asia → Europe | 12 h | Customs hold | On-time rate |
| B | Asia → North America | 18 h | Weather delay | Average delay duration |
| C | Southeast Asia → Australia | 24 h | Documentation issue | Exception resolution time |

Thresholds are editable by an admin on the **Scenarios** page. The dashboard highlights each scenario's primary KPI.

## Roles and permissions

| Capability | Admin | Operator | Customer |
|---|---|---|---|
| View shipments | all | all | own only |
| Create shipments | yes | yes | no |
| Edit shipments | yes | yes, while not delivered/cancelled | no |
| Delete shipments (soft) | yes | no | no |
| Add tracking events, update ETA, manage exceptions | yes | yes | no |
| Carriers and locations | view and manage | view | no |
| Scenarios | view and edit | view | no |
| Audit log | yes | no | no |
| Notifications and dashboard | yes | yes | own data |

Authorization is enforced by Laravel policies and Form Request `authorize()` methods, for both the web UI and the API.

## Tech stack

- PHP 8.2+, Laravel 12, Laravel Breeze (Blade) and Laravel Sanctum
- MariaDB/MySQL
- Tailwind CSS, Alpine.js, vanilla JavaScript, Vite
- Chart.js (bundled), Leaflet 1.9 (with SRI), OpenStreetMap tiles
- Open-Meteo geocoding and forecast APIs (no API key needed)
- PHPUnit (feature and unit tests)

## Quick start (local)

Requirements: PHP 8.2+ with `pdo_mysql`, `mbstring`, `intl`, `bcmath`; Composer 2; Node 20+; MariaDB or MySQL (for example XAMPP).

```bash
git clone <repository-url> cargotrace
cd cargotrace

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Create an empty database named `cargotrace` (phpMyAdmin or `mysql -u root -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"`), then check these values in `.env`:

```
APP_NAME=RAVUEL
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=
```

Then:

```bash
php artisan migrate --seed
npm run dev          # keep this running
php artisan serve    # in a second terminal
```

Open <http://localhost:8000>. On Windows with XAMPP, start MySQL in the XAMPP Control Panel first.

If the page looks unstyled, Vite is not running, or `public/hot` is stale: stop `npm run dev`, delete `public/hot`, and start it again (or run `npm run build`).

`CSP_MODE` defaults to `report-only`. Add `CSP_MODE=enforce` to `.env` to enforce the Content Security Policy locally, then run `php artisan config:clear`.

## Demo accounts

`php artisan migrate --seed` creates demo data (carriers, locations, scenarios, shipments with tracking events and exceptions) and these accounts:

| Role | Email |
|---|---|
| Admin | `admin@cargotrace.test` |
| Operator | `operator@cargotrace.test` |
| Customer | `customer1@cargotrace.test`, `customer2@cargotrace.test` |

The seeded password is `password`. **Never keep it on a public server.** Replace it with:

```bash
php artisan ravuel:demo-passwords "a-long-unique-passphrase"
```

The command updates every account whose email ends with `@cargotrace.test` and requires at least 12 characters.

Registration on the login page always creates a **customer** account.

## Running the tests

```bash
php artisan test
```

The suite covers status transitions, delay and ETA rules for scenarios A/B/C, exceptions, authorization per role, the REST API, external API integration (with `Http::fake`, no network needed), notifications, audit log, dashboard aggregates, and security (headers, CSP nonce, CORS, rate limits, token expiry, XSS escaping). The same suite runs on every push through `.github/workflows/tests.yml`.

## REST API

Base path `/api`. Authenticate with `POST /api/login` (returns a bearer token and `expires_at`), then send `Authorization: Bearer <token>`.

| Area | Endpoints |
|---|---|
| Auth | `POST /register`, `POST /login`, `POST /logout`, `GET /user` |
| Shipments | `GET/POST /shipments`, `GET/PATCH/DELETE /shipments/{id}` |
| Tracking | `GET/POST /shipments/{id}/tracking` |
| ETA | `PATCH /shipments/{id}/eta` |
| Exceptions | `GET/POST /shipments/{id}/exceptions`, `PATCH /exceptions/{id}` |
| Map and external | `GET /shipments/{id}/map`, `GET /shipments/{id}/weather`, `GET /geocode` |
| Notifications | `GET /notifications`, `POST /notifications/read-all`, `POST /notifications/{id}/read` |
| Reference data | `GET/POST /carriers`, `GET/POST /locations`, `GET/PUT /scenarios` (writes are admin only) |

Errors are always JSON. Rate limits: 120 requests/min per user, 5/min for login and register, 30/min for external lookups. Full reference: [`docs/API.md`](docs/API.md). Import `postman/CargoTrace.postman_collection.json` into Postman and set the `baseUrl` variable.

## Security

Summary of the measures (details in [`docs/SECURITY.md`](docs/SECURITY.md)):

- Authorization through policies on every action, role middleware on staff-only areas.
- Content Security Policy with a per-request nonce, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, HSTS over HTTPS, `no-store` cache control on authenticated pages and API responses.
- CORS allowlist, rate limiting on web, API, login and external lookups.
- Sanctum tokens expire (7 days by default), passwords are hashed, strong password rules apply in production.
- Mass assignment guarded, validation in Form Requests, output escaped by Blade.
- API keys are redacted from logs, external calls have timeouts and a stale-cache fallback.
- Immutable audit log and append-only tracking events.

## Accessibility and design

- Colour palette based on the Okabe-Ito set, checked against protanopia, deuteranopia and tritanopia simulation. Colour is never the only cue: badges have icons and text, severity uses a 1-3 bar indicator, map markers differ by shape.
- Text contrast meets WCAG 2.1 AA (4.5:1).
- Skip link, visible focus outlines, `prefers-reduced-motion` respected.
- Responsive layout down to phone width.

See [`docs/DESIGN.md`](docs/DESIGN.md).

## Project structure

```
app/
  Enums/                 statuses, severities, event and exception types
  Http/Controllers/      web controllers; Api/ for the REST API
  Http/Middleware/       SecurityHeaders, role checks
  Http/Requests/         Form Requests with validation and authorization
  Http/Resources/        API resources
  Models/                Eloquent models (Auditable trait)
  Policies/              authorization rules
  Services/              ShipmentService, TrackingService, EtaService,
                         ExceptionService, AlertService, DashboardService,
                         MapService, External/ (Open-Meteo)
  Console/Commands/      ravuel:demo-passwords
config/                  external.php, security.php, cors.php
database/                migrations, factories, seeders
resources/views/         Blade views and components
routes/                  web.php, api.php
tests/                   Feature and Unit tests
docs/                    documentation
deploy/                  deployment scripts
postman/                 Postman collection
```

## Documentation

| Document | Content |
|---|---|
| [`docs/ERD.md`](docs/ERD.md) | Entity relationship diagram and tables |
| [`docs/API.md`](docs/API.md) | REST API reference |
| [`docs/EXTERNAL_INTEGRATION.md`](docs/EXTERNAL_INTEGRATION.md) | Open-Meteo integration, caching, failure handling |
| [`docs/AUDIT_AND_NOTIFICATIONS.md`](docs/AUDIT_AND_NOTIFICATIONS.md) | Audit log, notifications, dashboard KPIs, search |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Security measures and configuration |
| [`docs/DESIGN.md`](docs/DESIGN.md) | Design system, palette, accessibility checks |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | Deployment overview, production settings |
| [`docs/DEPLOY_ORACLE.md`](docs/DEPLOY_ORACLE.md) | Deploy to an Oracle Cloud Always Free VM |
| [`docs/DEPLOY_INFINITYFREE.md`](docs/DEPLOY_INFINITYFREE.md) | Deploy to InfinityFree shared hosting |
| [`docs/QA_CHECKLIST.md`](docs/QA_CHECKLIST.md) | Final QA and submission checklist |

## Deployment

Two free-hosting paths are documented, see [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) to choose. In short:

- **VM (recommended when you have a card for verification)**: `deploy/oracle-setup.sh` installs nginx, PHP, MariaDB, builds the app, obtains a Let's Encrypt certificate and seeds demo data.
- **Shared hosting without SSH**: `deploy/build-shared-hosting.ps1` builds an upload-ready package (`htdocs/`) on Windows.

The app needs no queue worker and no cron job: delay and ETA are evaluated when tracking events and ETA changes are saved.

## Credits

Built for the Web Programming 2 final project with AI-assisted code generation, which the course permits. Map tiles © OpenStreetMap contributors. Weather and geocoding by Open-Meteo.
