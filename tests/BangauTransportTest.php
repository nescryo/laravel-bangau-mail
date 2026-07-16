<?php

namespace Bangau\LaravelMail\Tests;

use Bangau\LaravelMail\BangauTransport;
use Bangau\LaravelMail\Contracts\ApiClient;
use Bangau\LaravelMail\PayloadFactory;
use Bangau\LaravelMail\ValueObjects\ApiResponse;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

final class BangauTransportTest extends TestCase
{
    #[Test]
    public function it_marks_an_api_accepted_message_as_sent(): void
    {
        $client = new FakeApiClient(new ApiResponse(202, [
            'results' => [['message_id' => 'bangau-message-id']],
        ]));
        $transport = new BangauTransport($client, new PayloadFactory(null, 'LARAVEL_MAIL'));

        $sent = $transport->send((new Email())->from('from@example.com')->to('to@example.com')->subject('Subject')->text('Body'));

        self::assertSame('bangau-message-id', $sent->getMessageId());
        self::assertSame(['to@example.com'], $client->payload['to']);
    }

    #[Test]
    public function it_uses_the_fallback_transport_when_the_api_rejects_a_message(): void
    {
        $fallback = new RecordingFallbackTransport();
        $transport = new BangauTransport(
            new FakeApiClient(new ApiResponse(503, ['error' => 'maintenance'])),
            new PayloadFactory(null, 'LARAVEL_MAIL'),
            $fallback,
        );

        $sent = $transport->send((new Email())->from('from@example.com')->to('to@example.com')->subject('Subject')->text('Body'));

        self::assertTrue($fallback->wasUsed);
        self::assertSame('fallback-message-id', $sent->getMessageId());
    }
}

final class FakeApiClient implements ApiClient
{
    /** @var array<string, mixed> */
    public array $payload = [];

    public function __construct(private readonly ApiResponse $response)
    {
    }

    public function send(array $payload): ApiResponse
    {
        $this->payload = $payload;

        return $this->response;
    }
}

final class RecordingFallbackTransport implements TransportInterface
{
    public bool $wasUsed = false;

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->wasUsed = true;
        $sent = new SentMessage($message, $envelope ?? Envelope::create($message));
        $sent->setMessageId('fallback-message-id');

        return $sent;
    }

    public function __toString(): string
    {
        return 'test://fallback';
    }
}
