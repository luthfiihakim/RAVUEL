<?php

namespace Tests\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

trait FakesExternalApis
{
    protected function prepareExternalApis(): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        config(['external.retries' => 1, 'external.retry_delay_ms' => 0, 'external.api_key' => null]);
    }

    protected function weatherBody(array $current = []): array
    {
        return [
            'current_units' => ['temperature_2m' => '°C', 'wind_speed_10m' => 'km/h', 'precipitation' => 'mm'],
            'current' => array_merge([
                'time' => '2026-11-24T10:00',
                'temperature_2m' => 29.5,
                'wind_speed_10m' => 12.3,
                'precipitation' => 0.0,
                'weather_code' => 2,
            ], $current),
        ];
    }

    protected function fakeWeather(array $current = []): void
    {
        Http::fake(['https://api.open-meteo.com/*' => Http::response($this->weatherBody($current))]);
    }

    protected function fakeGeocoding(): void
    {
        Http::fake(['https://geocoding-api.open-meteo.com/*' => Http::response([
            'results' => [
                ['name' => 'Surabaya', 'admin1' => 'East Java', 'country' => 'Indonesia', 'latitude' => -7.24917, 'longitude' => 112.75083],
                ['name' => 'Surabaya Port', 'country' => 'Indonesia', 'latitude' => -7.2, 'longitude' => 112.73],
                ['name' => 'Broken row'],
            ],
        ])]);
    }

    protected function fakeTimeout(): void
    {
        Http::fake(['*' => fn () => throw new ConnectionException('Operation timed out')]);
    }
}
