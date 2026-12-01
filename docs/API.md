# CargoTrace REST API

Base URL: `http://127.0.0.1:8000/api`. All requests send `Accept: application/json`. Authentication uses Laravel Sanctum personal access tokens: `Authorization: Bearer <token>`.

## Using the API on the public demo

The public demo runs on free InfinityFree hosting, which serves an anti-bot JavaScript challenge (`aes.js` and a `__test` cookie) to every client that cannot run JavaScript. Browsers pass it transparently, but Postman, curl and similar clients receive an HTML page instead of JSON, even with a copied cookie, because the cookie is tied to the browser and IP address that solved it. This comes from the hosting, not from the application. Use a local server (`php artisan serve`, base URL `http://127.0.0.1:8000`) or a host without the challenge to exercise the API; the same behaviour is covered by `php artisan test`.

## Conventions

- Success: `{ "data": ... }`. Lists add `links` and `meta` (pagination).
- Errors always JSON: `{ "message": "..." }`, validation adds `"errors": { "field": ["..."] }`.
- Status codes: 200, 201 (created), 204 (deleted), 401 (no/invalid token), 403 (role not allowed), 404, 422 (validation or business rule), 429 (rate limit), 500 (no stack trace exposed).
- Rate limits: 120 requests/min per user on protected routes, 5 requests/min per email+IP on `register` and `login`, 30 requests/min per user on `weather` and `geocode`.
- External provider failures (timeout, 5xx, bad payload) return `503 { "message": "... is temporarily unavailable." }`. Weather falls back to the last cached reading (`stale: true`) when one exists.
- Timestamps are ISO 8601 and may be sent with any UTC offset; they are stored in the application timezone.

## Endpoints

| Method | Path | Roles | Description |
|---|---|---|---|
| POST | /register | public | Create a customer account, returns token |
| POST | /login | public | Returns token |
| POST | /logout | any | Revokes the current token |
| GET | /user | any | Current user |
| GET | /shipments | any (customer: own only) | List with filters, sorting, pagination |
| POST | /shipments | admin, operator | Create shipment with items |
| GET | /shipments/{id} | any (customer: own only) | Detail with ETA explanation and current location |
| PATCH/PUT | /shipments/{id} | admin, operator | Update a non-terminal shipment |
| DELETE | /shipments/{id} | admin | Soft delete |
| GET | /shipments/{id}/tracking | any (customer: own only) | Timeline (50 per page) |
| POST | /shipments/{id}/tracking | admin, operator | Add STATUS_CHANGE or CHECKPOINT event |
| PATCH | /shipments/{id}/eta | admin, operator | Update ETA with reason, recomputes delay |
| GET | /shipments/{id}/exceptions | any (customer: own only) | List exceptions |
| POST | /shipments/{id}/exceptions | admin, operator | Open exception |
| PATCH | /exceptions/{id} | admin, operator | Move to INVESTIGATING or RESOLVED (notes required to resolve; a RESOLVED exception is final and returns 403) |
| GET | /notifications | any | Own notifications (`?unread=1`, `per_page`), unread count in `meta_unread` |
| POST | /notifications/{id}/read | any | Mark one of your notifications as read |
| POST | /notifications/read-all | any | Mark all as read |
| GET | /shipments/{id}/map | any (customer: own only) | Origin, destination, tracked path, current position |
| GET | /shipments/{id}/weather | any (customer: own only) | Current weather at the last tracked position (origin if untracked) |
| GET | /geocode?q= | admin | Place search (3-100 chars), returns name, region, country, latitude, longitude |
| GET/POST | /carriers | read: admin, operator; write: admin | Master data |
| GET/POST | /locations | read: admin, operator; write: admin | Master data |
| GET | /scenarios | admin, operator | Scenarios A/B/C |
| PUT | /scenarios/{id} | admin | Edit threshold, re-evaluates shipments |

## Shipment list query parameters

`status`, `carrier_id`, `scenario_id`, `origin_location_id`, `destination_location_id`, `is_delayed` (1/0), `search` (shipment number, cargo type, customer name or company), `date_from`, `date_to` (expected arrival), `sort` (`created_at`, `expected_arrival_at`, `shipment_number`, `delay_minutes`; prefix `-` for descending, default `-created_at`), `per_page` (1-100, default 15), `page`.

## Business rules enforced by the API

- Status transitions: CREATED -> BOOKED | CANCELLED; BOOKED -> PICKED_UP | CANCELLED; PICKED_UP -> IN_TRANSIT; IN_TRANSIT -> DELIVERED. DELIVERED and CANCELLED are terminal.
- Tracking events are append-only, must be chronological and not in the future.
- Delay is calculated from the scenario threshold (A 12h, B 18h, C 24h): LOW up to 6h, MEDIUM up to the threshold, HIGH above it.
- `role`, `status`, `shipment_number`, `created_by` and `is_delayed` cannot be set by the client.

## Example

```
POST /api/login
{ "email": "operator@ravuel.id", "password": "password" }

POST /api/shipments/1/tracking
Authorization: Bearer <token>
{ "event_type": "STATUS_CHANGE", "status": "BOOKED", "occurred_at": "2026-11-24T09:00:00+07:00" }
```

Import `postman/CargoTrace.postman_collection.json` into Postman. Run a Login request first; it stores the token in the `token` collection variable.
