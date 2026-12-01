<?php

namespace Tests\Feature\Security;

use App\Exceptions\ExternalServiceException;
use App\Services\External\WeatherService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\Support\FakesExternalApis;
use Tests\TestCase;

class LogRedactionAndPasswordTest extends TestCase
{
    use FakesExternalApis;

    public function test_api_keys_never_reach_the_logs(): void
    {
        $this->prepareExternalApis();
        config(['external.api_key' => 'SUPERSECRET']);

        Http::fake(['*' => fn () => throw new ConnectionException('cURL error 28 for https://api.open-meteo.com/v1/forecast?latitude=1&apikey=SUPERSECRET&timezone=auto')]);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn (string $message) => ! str_contains($message, 'SUPERSECRET') && str_contains($message, 'apikey=***'));

        $this->expectException(ExternalServiceException::class);

        app(WeatherService::class)->current(1.0, 103.0);
    }

    public function test_production_requires_a_strong_password(): void
    {
        $this->app['env'] = 'production';
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);

        $weak = ['password123', 'alllowercase1', 'SHORTpw1', 'NoDigitsHereAtAll'];

        foreach ($weak as $password) {
            $this->assertTrue(
                Validator::make(['password' => $password], ['password' => Password::defaults()])->fails(),
                "{$password} should be rejected in production"
            );
        }

        $this->assertFalse(
            Validator::make(['password' => 'Str0ng-Passw0rd!x'], ['password' => Password::defaults()])->fails()
        );
    }

    public function test_local_environment_keeps_the_relaxed_default(): void
    {
        $this->assertFalse(
            Validator::make(['password' => 'password'], ['password' => Password::defaults()])->fails()
        );
        $this->assertTrue(
            Validator::make(['password' => 'short'], ['password' => Password::defaults()])->fails()
        );
    }
}
