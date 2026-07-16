<?php

namespace Bangau\LaravelMail\Tests;

use Bangau\LaravelMail\PayloadFactory;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class PayloadFactoryTest extends TestCase
{
    #[Test]
    public function it_builds_a_provider_payload_from_a_laravel_email(): void
    {
        $email = (new Email())
            ->from('author@example.com')
            ->to('reader@example.com')
            ->cc('editor@example.com')
            ->bcc('audit@example.com')
            ->subject('Submission received')
            ->text('Plain copy')
            ->html('<p>HTML copy</p>')
            ->attach('attachment content', 'receipt.txt', 'text/plain');

        $payload = (new PayloadFactory('no-reply@example.com', 'SUBMISSION_ACK'))
            ->make($email, Envelope::create($email));

        self::assertSame('no-reply@example.com', $payload['from']);
        self::assertSame(['reader@example.com'], $payload['to']);
        self::assertSame(['editor@example.com'], $payload['cc']);
        self::assertSame(['audit@example.com'], $payload['bcc']);
        self::assertSame('Submission received', $payload['subject']);
        self::assertSame('Plain copy', $payload['text']);
        self::assertSame('<p>HTML copy</p>', $payload['html']);
        self::assertSame('SUBMISSION_ACK', $payload['meta']['source']);
        self::assertSame('receipt.txt', $payload['attachments'][0]['filename']);
        self::assertSame('text/plain', $payload['attachments'][0]['content_type']);
        self::assertSame(base64_encode('attachment content'), $payload['attachments'][0]['content']);
    }

    #[Test]
    public function it_uses_the_envelope_sender_when_the_email_has_no_from_address(): void
    {
        $email = (new Email())
            ->to('reader@example.com')
            ->subject('Submission received')
            ->text('Plain copy');

        $envelope = new Envelope(
            new Address('sender@example.com'),
            [new Address('reader@example.com')],
        );

        $payload = (new PayloadFactory(null, 'SUBMISSION_ACK'))->make($email, $envelope);

        self::assertSame('sender@example.com', $payload['from']);
    }
}
