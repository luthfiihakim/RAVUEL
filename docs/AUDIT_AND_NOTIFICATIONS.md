# Audit log, notifications and dashboard

## Audit log

- Table `audit_logs`, model `AuditLog`. Entries cannot be updated or deleted (the model throws).
- Shipments, carriers, locations, scenarios and exceptions use the `Auditable` trait. Every create, update and delete stores the acting user, old and new values (changed fields only), and the IP address.
- Sign-in events are recorded: `auth.login`, `auth.failed`, `auth.logout` (web and API). Only the email is stored, never the password.
- `password`, `remember_token`, `created_at` and `updated_at` are never stored in the diff.
- Console runs (seeders, artisan) are not audited so demo data does not flood the log. Tests run with auditing on.
- Only admins can open `/audit-logs`, with filters for entity, action, user and date range.

## Notifications

Database notifications (`ShipmentAlert`), created by `AlertService`:

| Event | Recipients |
|---|---|
| Delay appears or its severity escalates (LOW to MEDIUM to HIGH) | customer, admins, operators |
| Exception opened | customer, admins, operators |
| Exception resolved | customer, admins, operators |
| Shipment status changes | customer |

The user who performed the action is never notified about it. A downgrade or an unchanged severity does not notify again. The bell in the navigation shows the unread count, `/notifications` lists them, and clicking one marks it read and opens the shipment. A user can only read their own notifications.

## Dashboard

Shows KPI cards, three charts (status, shipments created in the last 6 months, exceptions by type), the KPI table per scenario and the most delayed active shipments. Customers only see their own data. Scenario KPIs:

- On-time rate: delivered shipments that were not delayed, divided by delivered shipments.
- Average delay: mean `delay_minutes` of delayed shipments.
- Average exception resolution: mean time from detection to resolution of resolved exceptions.

Each scenario highlights its own primary KPI (scenario A, B and C each define one). Charts use Chart.js bundled through Vite (`npm install chart.js`), no external script is loaded.

## Search and filters

The shipment list (web and API) searches shipment number, cargo type, customer name and company, and filters by status, delay, carrier, scenario and arrival date range, with sorting and 10/25/50 per page. Filters survive pagination. Wildcard characters in the search text are escaped.
