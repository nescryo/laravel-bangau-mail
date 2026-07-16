<?php

namespace Bangau\LaravelMail\ValueObjects;

final class ApiResponse
{
    /** @param array<string, mixed>|string|null $body */
    public function __construct(
        public readonly int $status,
        public readonly array|string|null $body,
        public readonly ?string $error = null,
    ) {
    }

    public function accepted(): bool
    {
        return $this->status === 202;
    }

    public function firstMessageId(): ?string
    {
        if (!is_array($this->body)) {
            return null;
        }

        foreach ((array) ($this->body['results'] ?? []) as $result) {
            if (is_array($result) && !empty($result['message_id'])) {
                return (string) $result['message_id'];
            }
        }

        return null;
    }
}
