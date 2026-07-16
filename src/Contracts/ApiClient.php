<?php

namespace Bangau\LaravelMail\Contracts;

use Bangau\LaravelMail\ValueObjects\ApiResponse;

interface ApiClient
{
    /** @param array<string, mixed> $payload */
    public function send(array $payload): ApiResponse;
}
