<?php

namespace App\Services\Email\Contracts;

/**
 * Result of a provider send attempt.
 *
 * "accepted" means the provider accepted the request for processing.
 * It is NOT a delivery confirmation.
 */
final readonly class ProviderResult
{
    /**
     * @param  array<string, mixed>  $raw  Raw provider response for logging.
     */
    public function __construct(
        public bool $accepted,
        public ?string $providerMessageId = null,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public array $raw = [],
    ) {}

    public static function accepted(?string $providerMessageId = null, array $raw = []): self
    {
        return new self(accepted: true, providerMessageId: $providerMessageId, raw: $raw);
    }

    public static function rejected(string $errorCode, string $errorMessage, array $raw = []): self
    {
        return new self(accepted: false, errorCode: $errorCode, errorMessage: $errorMessage, raw: $raw);
    }
}
