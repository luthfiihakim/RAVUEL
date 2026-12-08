<?php

namespace App\Services\External;

use App\Exceptions\ExternalServiceException;
use App\Models\Shipment;
use Illuminate\Support\Facades\Cache;

class WeatherService
{
    private const CONDITIONS = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Rime fog',
        51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Dense drizzle', 56 => 'Freezing drizzle', 57 => 'Freezing drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 66 => 'Freezing rain', 67 => 'Heavy freezing rain',
        71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow', 77 => 'Snow grains',
        80 => 'Light rain showers', 81 => 'Rain showers', 82 => 'Violent rain showers',
        85 => 'Snow showers', 86 => 'Heavy snow showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm with hail', 99 => 'Severe thunderstorm with hail',
    ];

    private const WARNING_CODES = [65, 67, 75, 82, 86, 95, 96, 99];

    public function __construct(private ExternalHttp $http)
    {
    }

    public function forShipment(Shipment $shipment): array
    {
        $event = $shipment->currentLocationEvent();

        if ($event) {
            $location = [
                'name' => $event->location_name ?: 'Last tracked position',
                'latitude' => (float) $event->latitude,
                'longitude' => (float) $event->longitude,
                'source' => 'tracking',
            ];
        } else {
            $origin = $shipment->origin;
            $location = [
                'name' => $origin->name,
                'latitude' => (float) $origin->latitude,
                'longitude' => (float) $origin->longitude,
                'source' => 'origin',
            ];
        }

        return [
            'location' => $location,
            'weather' => $this->current($location['latitude'], $location['longitude']),
        ];
    }

    public function current(float $latitude, float $longitude): array
    {
        $latitude = round($latitude, 2);
        $longitude = round($longitude, 2);
        $key = "weather:{$latitude}:{$longitude}";

        if ($cached = Cache::get($key)) {
            return $cached + ['stale' => false];
        }

        try {
            $data = $this->fetch($latitude, $longitude);
        } catch (ExternalServiceException $e) {
            if ($stale = Cache::get($key.':stale')) {
                return $stale + ['stale' => true];
            }

            throw $e;
        }

        Cache::put($key, $data, config('external.weather_cache_seconds'));
        Cache::put($key.':stale', $data, config('external.weather_stale_seconds'));

        return $data + ['stale' => false];
    }

    private function fetch(float $latitude, float $longitude): array
    {
        $json = $this->http->get(config('external.forecast_url'), [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
            'timezone' => 'auto',
        ], 'Weather service');

        $current = $json['current'] ?? null;

        if (! is_array($current) || ! isset($current['temperature_2m'], $current['weather_code'])) {
            throw new ExternalServiceException('Weather service returned an unexpected response.');
        }

        $units = $json['current_units'] ?? [];
        $code = (int) $current['weather_code'];
        $wind = (float) ($current['wind_speed_10m'] ?? 0);
        $precipitation = (float) ($current['precipitation'] ?? 0);

        return [
            'temperature' => (float) $current['temperature_2m'],
            'temperature_unit' => $units['temperature_2m'] ?? '°C',
            'wind_speed' => $wind,
            'wind_unit' => $units['wind_speed_10m'] ?? 'km/h',
            'precipitation' => $precipitation,
            'precipitation_unit' => $units['precipitation'] ?? 'mm',
            'weather_code' => $code,
            'condition' => self::CONDITIONS[$code] ?? 'Unknown',
            'risk' => in_array($code, self::WARNING_CODES, true) || $wind >= 50 || $precipitation >= 10 ? 'warning' : 'normal',
            'observed_at' => $current['time'] ?? null,
        ];
    }
}
