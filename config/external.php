<?php

return [
    'geocoding_url' => env('GEOCODING_API_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
    'forecast_url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
    'api_key' => env('OPEN_METEO_API_KEY'),
    'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    'connect_timeout' => (int) env('EXTERNAL_API_CONNECT_TIMEOUT', 3),
    'retries' => (int) env('EXTERNAL_API_RETRIES', 2),
    'retry_delay_ms' => (int) env('EXTERNAL_API_RETRY_DELAY_MS', 200),
    'weather_cache_seconds' => (int) env('WEATHER_CACHE_SECONDS', 600),
    'weather_stale_seconds' => (int) env('WEATHER_STALE_SECONDS', 21600),
    'geocode_cache_seconds' => (int) env('GEOCODE_CACHE_SECONDS', 86400),
];
