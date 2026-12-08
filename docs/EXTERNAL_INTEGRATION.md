# External API integration

CargoTrace uses the Open-Meteo public APIs through the Laravel HTTP Client:

| Feature | Provider endpoint | Used for |
|---|---|---|
| Geocoding | `https://geocoding-api.open-meteo.com/v1/search` | "Find coordinates" on the location form, `GET /api/geocode` |
| Weather | `https://api.open-meteo.com/v1/forecast` | Weather panel on the shipment page, `GET /api/shipments/{id}/weather` |

Open-Meteo needs no key for non-commercial use. A key is optional and is read from `.env`, never hard coded.

## Configuration (`config/external.php`, all optional in `.env`)

```
OPEN_METEO_API_KEY=
GEOCODING_API_URL=https://geocoding-api.open-meteo.com/v1/search
WEATHER_API_URL=https://api.open-meteo.com/v1/forecast
EXTERNAL_API_TIMEOUT=5
EXTERNAL_API_CONNECT_TIMEOUT=3
EXTERNAL_API_RETRIES=2
EXTERNAL_API_RETRY_DELAY_MS=200
WEATHER_CACHE_SECONDS=600
WEATHER_STALE_SECONDS=21600
GEOCODE_CACHE_SECONDS=86400
```

After editing `.env` run `php artisan config:clear`. When using a commercial plan set `GEOCODING_API_URL` and `WEATHER_API_URL` to the customer-api hosts and fill in `OPEN_METEO_API_KEY`.

## Failure handling

- Connect timeout 3 s, total timeout 5 s, up to 2 attempts on connection errors and 5xx responses.
- Any failure becomes an `ExternalServiceException`, rendered as JSON `503`. No provider details or stack traces reach the client, and a warning is written to the log.
- Weather results are cached for 10 minutes per rounded coordinate (2 decimals). A longer-lived copy is used as a fallback and flagged `stale: true` if the provider is down.
- The weather panel loads after the page through a separate request, so a provider outage never blocks the shipment page.
- Geocoding results are cached for 24 hours. Failed lookups are never cached.
- `weather` and `geocode` endpoints are limited to 30 requests per minute per user.
- Geocoding is restricted to users allowed to create locations (admin).

## Map

Leaflet 1.9.4 (pinned, with subresource integrity) and OpenStreetMap tiles. The shipment page shows origin, destination, the tracked path and the current position. `/map` shows all active shipments visible to the user: blue on schedule, red delayed, gray not tracked yet. Popups are built with DOM text nodes, so database values are never injected as HTML.
