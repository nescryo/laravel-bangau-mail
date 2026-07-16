<?php

namespace Bangau\LaravelMail\Http;

use Bangau\LaravelMail\Contracts\ApiClient;
use Bangau\LaravelMail\ValueObjects\ApiResponse;

final class HttpApiClient implements ApiClient
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $apiKey,
        private readonly int $timeout = 15,
        private readonly bool $allowInsecureEndpoint = false,
    ) {
        if (parse_url($this->endpoint, PHP_URL_SCHEME) !== 'https' && !$this->allowInsecureEndpoint) {
            throw new \InvalidArgumentException('Bangau endpoint must use HTTPS. Set allow_insecure_endpoint only for trusted development networks.');
        }
    }

    public function send(array $payload): ApiResponse
    {
        $json = json_encode($payload, JSON_THROW_ON_ERROR);
        $url = rtrim($this->endpoint, '/') . '/sendmail';
        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-API-Key: ' . $this->apiKey,
        ];

        if (function_exists('curl_init')) {
            return $this->sendWithCurl($url, $headers, $json);
        }

        return $this->sendWithStream($url, $headers, $json);
    }

    /** @param list<string> $headers */
    private function sendWithCurl(string $url, array $headers, string $json): ApiResponse
    {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $json,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $raw = curl_exec($handle);
        $error = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        return new ApiResponse($status, $raw === false ? null : $this->decode($raw), $raw === false ? $error : null);
    }

    /** @param list<string> $headers */
    private function sendWithStream(string $url, array $headers, string $json): ApiResponse
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $json,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $context);
        $status = 0;

        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches)) {
            $status = (int) $matches[1];
        }

        return new ApiResponse($status, $raw === false ? null : $this->decode($raw), $raw === false ? 'Unable to connect to Bangau API.' : null);
    }

    /** @return array<string, mixed>|string */
    private function decode(string $raw): array|string
    {
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : $raw;
    }
}
