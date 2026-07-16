<?php

namespace Bangau\LaravelMail;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\RawMessage;

final class PayloadFactory
{
    public function __construct(
        private readonly ?string $configuredSender,
        private readonly string $source,
    ) {
    }

    /** @return array<string, mixed> */
    public function make(RawMessage $message, Envelope $envelope): array
    {
        if (!$message instanceof Email) {
            throw new \InvalidArgumentException('Bangau only supports Symfony Email messages.');
        }

        $html = $this->body($message->getHtmlBody());
        $text = $this->body($message->getTextBody());

        if ($text === '' && $html !== '') {
            $text = trim(strip_tags($html));
        }

        $payload = [
            'from' => $this->configuredSender ?: $this->firstAddress($message->getFrom(), $envelope->getSender()->getAddress()),
            'to' => $this->addresses($message->getTo()),
            'cc' => $this->addresses($message->getCc()),
            'bcc' => $this->addresses($message->getBcc()),
            'subject' => $message->getSubject() ?? '',
            'text' => $text,
            'html' => $html,
            'meta' => [
                'platform' => 'laravel',
                'source' => $this->source,
            ],
        ];

        if ($payload['to'] === []) {
            $payload['to'] = $this->addresses($envelope->getRecipients());
        }

        $attachments = array_map($this->attachment(...), $message->getAttachments());
        if ($attachments !== []) {
            $payload['attachments'] = $attachments;
        }

        return array_filter($payload, static fn (mixed $value): bool => $value !== []);
    }

    /** @param resource|string|null $body */
    private function body(mixed $body): string
    {
        if (is_resource($body)) {
            return stream_get_contents($body) ?: '';
        }

        return (string) $body;
    }

    /** @param array<Address> $addresses
     *  @return list<string>
     */
    private function addresses(array $addresses): array
    {
        return array_map(static fn (Address $address): string => $address->getAddress(), $addresses);
    }

    /** @param array<Address> $addresses */
    private function firstAddress(array $addresses, string $fallback): string
    {
        return isset($addresses[0]) ? $addresses[0]->getAddress() : $fallback;
    }

    /** @return array{filename: string, content_type: string, content: string} */
    private function attachment(DataPart $attachment): array
    {
        return [
            'filename' => $attachment->getFilename() ?: 'attachment',
            'content_type' => $attachment->getMediaType() . '/' . $attachment->getMediaSubtype(),
            'content' => base64_encode($attachment->getBody()),
        ];
    }
}
