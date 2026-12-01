<?php

namespace App\Services\External;

use Illuminate\Support\Facades\Cache;

class GeocodingService
{
    public function __construct(private ExternalHttp $http)
    {
    }

    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);
        $key = 'geocode:'.sha1(mb_strtolower($query)).':'.$limit;

        return Cache::remember($key, config('external.geocode_cache_seconds'), fn () => $this->fetch($query, $limit));
    }

    private function fetch(string $query, int $limit): array
    {
        $json = $this->http->get(config('external.geocoding_url'), [
            'name' => $query,
            'count' => $limit,
            'language' => 'en',
            'format' => 'json',
        ], 'Geocoding service');

        return collect($json['results'] ?? [])
            ->filter(fn ($row) => is_array($row) && isset($row['latitude'], $row['longitude']))
            ->map(fn (array $row) => [
                'name' => (string) ($row['name'] ?? ''),
                'region' => $row['admin1'] ?? null,
                'country' => (string) ($row['country'] ?? ''),
                'latitude' => round((float) $row['latitude'], 7),
                'longitude' => round((float) $row['longitude'], 7),
            ])
            ->values()
            ->all();
    }
}
