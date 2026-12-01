<?php

namespace App\Services\External;

use App\Exceptions\ExternalServiceException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalHttp
{
    public function get(string $url, array $query, string $service): array
    {
        if ($key = config('external.api_key')) {
            $query['apikey'] = $key;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(config('external.connect_timeout'))
                ->timeout(config('external.timeout'))
                ->retry(
                    config('external.retries'),
                    config('external.retry_delay_ms'),
                    fn (Throwable $e) => $e instanceof ConnectionException
                        || ($e instanceof RequestException && $e->response->serverError()),
                    throw: false
                )
                ->get($url, $query);
        } catch (HttpClientException $e) {
            Log::warning("{$service} request failed: ".$this->redact($e->getMessage()));

            throw new ExternalServiceException("{$service} is temporarily unavailable.", 0, $e);
        }

        if ($response->failed()) {
            Log::warning("{$service} returned HTTP {$response->status()}.");

            throw new ExternalServiceException("{$service} is temporarily unavailable.");
        }

        $json = $response->json();

        if (! is_array($json)) {
            Log::warning("{$service} returned an unreadable response.");

            throw new ExternalServiceException("{$service} returned an unexpected response.");
        }

        return $json;
    }

    private function redact(string $message): string
    {
        return preg_replace('/(api_?key=)[^&\s\'"]+/i', '$1***', $message) ?? '';
    }
}
