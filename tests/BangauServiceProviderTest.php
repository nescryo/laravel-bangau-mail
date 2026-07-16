<?php

namespace Bangau\LaravelMail\Tests;

use Bangau\LaravelMail\BangauTransport;
use Illuminate\Mail\MailManager;
use PHPUnit\Framework\Attributes\Test;

final class BangauServiceProviderTest extends TestCase
{
    #[Test]
    public function it_registers_the_bangau_transport_with_laravel_mail(): void
    {
        $config = [
            'transport' => 'bangau',
            'endpoint' => 'https://mail-api.example.test',
            'api_key' => 'test-key',
            'fallback_on_failure' => false,
        ];

        $transport = $this->app->make(MailManager::class)->createSymfonyTransport($config);

        self::assertInstanceOf(BangauTransport::class, $transport);
    }
}
