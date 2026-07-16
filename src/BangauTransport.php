<?php

namespace Bangau\LaravelMail;

use Bangau\LaravelMail\Contracts\ApiClient;
use Bangau\LaravelMail\Exceptions\ApiDeliveryException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class BangauTransport extends AbstractTransport
{
    public function __construct(
        private readonly ApiClient $client,
        private readonly PayloadFactory $payloadFactory,
        private readonly ?TransportInterface $fallback = null,
    ) {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        try {
            $response = $this->client->send($this->payloadFactory->make(
                $message->getOriginalMessage(),
                $message->getEnvelope(),
            ));

            if (!$response->accepted()) {
                throw new ApiDeliveryException($response->error ?: "Bangau API returned HTTP {$response->status}.");
            }

            if ($messageId = $response->firstMessageId()) {
                $message->setMessageId($messageId);
            }
        } catch (\Throwable $exception) {
            if ($this->fallback === null) {
                throw $exception instanceof ApiDeliveryException
                    ? $exception
                    : new ApiDeliveryException($exception->getMessage(), 0, $exception);
            }

            $fallbackMessage = $this->fallback->send(
                $message->getOriginalMessage(),
                $message->getEnvelope(),
            );

            if ($fallbackMessage !== null) {
                $message->setMessageId($fallbackMessage->getMessageId());
            }

            $this->getLogger()->warning('Bangau API delivery failed; message sent through fallback mailer.', [
                'exception' => $exception,
            ]);
        }
    }

    public function __toString(): string
    {
        return 'bangau://api';
    }
}
