<?php

namespace App\Services\Email\Contracts;

use DateTimeImmutable;

/**
 * Normalised delivery event parsed from a verified provider callback.
 *
 * The "type" vocabulary is fixed by this service (see App\Support\Email\EmailStatus);
 * each adapter is responsible for mapping the provider's own event names onto it.
 */
final readonly class ProviderEvent
{
    public const TYPE_DELIVERED = 'delivered';
    public const TYPE_BOUNCED = 'bounced';
    public const TYPE_FAILED = 'failed';

    /**
     * @param  array<string, mixed>  $raw  Raw provider callback payload.
     */
    public function __construct(
        public string $type,
        public ?string $providerMessageId = null,
        public ?DateTimeImmutable $occurredAt = null,
        public array $raw = [],
    ) {}
}
