<?php

namespace Bangau\LaravelMail\Tests;

use Bangau\LaravelMail\Http\HttpApiClient;
use PHPUnit\Framework\Attributes\Test;

final class HttpApiClientTest extends TestCase
{
    #[Test]
    public function it_requires_https_by_default(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new HttpApiClient('http://mail-api.example.test', 'test-key');
    }

    #[Test]
    public function it_allows_an_explicitly_trusted_insecure_endpoint(): void
    {
        $client = new HttpApiClient('http://mail-api.example.test', 'test-key', 15, true);

        self::assertInstanceOf(HttpApiClient::class, $client);
    }
}
