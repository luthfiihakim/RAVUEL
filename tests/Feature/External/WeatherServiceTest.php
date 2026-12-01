<?php

namespace Tests\Feature\External;

use App\Exceptions\ExternalServiceException;
use App\Services\External\WeatherService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesExternalApis;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use FakesExternalApis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareExternalApis();
    }

    public function test_parses_current_weather(): void
    {
        $this->fakeWeather();

        $weather = app(WeatherService::class)->current(-6.1, 106.8);

        $this->assertSame(29.5, $weather['temperature']);
        $this->assertSame('°C', $weather['temperature_unit']);
        $this->assertSame('Partly cloudy', $weather['condition']);
        $this->assertSame('normal', $weather['risk']);
        $this->assertFalse($weather['stale']);
    }

    public function test_severe_conditions_raise_a_warning(): void
    {
        $this->fakeWeather(['weather_code' => 95]);
        $this->assertSame('warning', app(WeatherService::class)->current(1.0, 103.0)['risk']);

        Cache::flush();
        $this->fakeWeather(['wind_speed_10m' => 62.0]);
        $this->assertSame('warning', app(WeatherService::class)->current(1.0, 103.0)['risk']);

        Cache::flush();
        $this->fakeWeather(['precipitation' => 14.0]);
        $this->assertSame('warning', app(WeatherService::class)->current(1.0, 103.0)['risk']);
    }

    public function test_unknown_weather_code_has_a_fallback_label(): void
    {
        $this->fakeWeather(['weather_code' => 1234]);

        $this->assertSame('Unknown', app(WeatherService::class)->current(1.0, 103.0)['condition']);
    }

    public function test_nearby_coordinates_share_the_cache(): void
    {
        $this->fakeWeather();

        app(WeatherService::class)->current(-6.1041, 106.8012);
        app(WeatherService::class)->current(-6.1049, 106.8049);

        Http::assertSentCount(1);
    }

    public function test_uses_stale_data_when_the_service_fails(): void
    {
        $this->fakeWeather();
        app(WeatherService::class)->current(-6.1, 106.8);

        Cache::forget('weather:-6.1:106.8');
        $this->fakeTimeout();

        $weather = app(WeatherService::class)->current(-6.1, 106.8);

        $this->assertTrue($weather['stale']);
        $this->assertSame(29.5, $weather['temperature']);
    }

    public function test_fails_when_there_is_no_cached_fallback(): void
    {
        $this->fakeTimeout();

        $this->expectException(ExternalServiceException::class);

        app(WeatherService::class)->current(-6.1, 106.8);
    }

    public function test_malformed_payload_is_rejected(): void
    {
        Http::fake(['*' => Http::response(['current' => ['time' => 'x']])]);

        $this->expectException(ExternalServiceException::class);

        app(WeatherService::class)->current(-6.1, 106.8);
    }
}
