<?php

namespace App\Services\Email\Contracts;

/**
 * Normalised outbound email handed to a provider adapter.
 *
 * Provider-agnostic on purpose: adapters map these fields to whatever the
 * provider API expects once its documentation is supplied.
 */
final readonly class ProviderMessage
{
    /**
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>   $metadata
     */
    public function __construct(
        public string $fromEmail,
        public ?string $fromName,
        public string $toEmail,
        public ?string $toName,
        public ?string $replyTo,
        public string $subject,
        public string $htmlBody,
        public ?string $textBody,
        public array $headers = [],
        public array $metadata = [],
    ) {}
}
