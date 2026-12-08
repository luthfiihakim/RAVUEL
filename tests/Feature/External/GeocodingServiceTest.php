<?php

namespace Tests\Feature\External;

use App\Exceptions\ExternalServiceException;
use App\Services\External\GeocodingService;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakesExternalApis;
use Tests\TestCase;

class GeocodingServiceTest extends TestCase
{
    use FakesExternalApis;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepareExternalApis();
    }

    public function test_parses_results_and_skips_rows_without_coordinates(): void
    {
        $this->fakeGeocoding();

        $results = app(GeocodingService::class)->search('Surabaya');

        $this->assertCount(2, $results);
        $this->assertSame('Surabaya', $results[0]['name']);
        $this->assertSame('East Java', $results[0]['region']);
        $this->assertSame(-7.24917, $results[0]['latitude']);
        $this->assertNull($results[1]['region']);
    }

    public function test_empty_result_set_returns_empty_array(): void
    {
        Http::fake(['*' => Http::response(['generationtime_ms' => 0.5])]);

        $this->assertSame([], app(GeocodingService::class)->search('zzzzzz'));
    }

    public function test_results_are_cached(): void
    {
        $this->fakeGeocoding();

        app(GeocodingService::class)->search('Surabaya');
        app(GeocodingService::class)->search('  surabaya ');

        Http::assertSentCount(1);
    }

    public function test_timeout_becomes_external_service_exception(): void
    {
        $this->fakeTimeout();

        $this->expectException(ExternalServiceException::class);

        app(GeocodingService::class)->search('Surabaya');
    }

    public function test_server_error_becomes_external_service_exception(): void
    {
        Http::fake(['*' => Http::response('boom', 500)]);

        $this->expectException(ExternalServiceException::class);

        app(GeocodingService::class)->search('Surabaya');
    }

    public function test_failures_are_not_cached(): void
    {
        Http::fake(['*' => Http::sequence()->push('boom', 500)->push(['results' => []], 200)]);

        try {
            app(GeocodingService::class)->search('Surabaya');
            $this->fail('Expected an exception.');
        } catch (ExternalServiceException) {
        }

        $this->assertSame([], app(GeocodingService::class)->search('Surabaya'));
    }

    public function test_non_json_body_is_rejected(): void
    {
        Http::fake(['*' => Http::response('<html>nope</html>', 200)]);

        $this->expectException(ExternalServiceException::class);

        app(GeocodingService::class)->search('Surabaya');
    }

    public function test_api_key_is_sent_only_when_configured(): void
    {
        $this->fakeGeocoding();
        app(GeocodingService::class)->search('Surabaya');
        Http::assertSent(fn ($request) => ! isset($request['apikey']));

        config(['external.api_key' => 'secret-key']);
        app(GeocodingService::class)->search('Jakarta');
        Http::assertSent(fn ($request) => ($request['apikey'] ?? null) === 'secret-key');
    }
}
