<?php

namespace App\Services\Email\Contracts;

/**
 * Contract every external email provider adapter must implement.
 *
 * The concrete provider has not been chosen yet. Implementations must be
 * added ONLY after the owner supplies the provider's API documentation.
 * Nothing in this interface assumes any provider-specific detail.
 */
interface EmailProviderInterface
{
    /**
     * Stable driver name used in config/email.php (e.g. "null").
     */
    public function name(): string;

    /**
     * Hand a normalised outbound message to the provider.
     *
     * A successful result means the provider ACCEPTED the request — it is
     * NOT proof of delivery. Delivery/bounce status must come from verified
     * provider callbacks or status queries.
     *
     * @throws \App\Services\Email\Exceptions\ProviderNotConfiguredException
     */
    public function send(ProviderMessage $message): ProviderResult;

    /**
     * Whether this provider can deliver delivery/bounce events back to us.
     */
    public function supportsCallbacks(): bool;

    /**
     * Verify authenticity of an incoming provider callback.
     * Signature mechanism is provider-specific and supplied by the owner.
     */
    public function verifyCallback(array $headers, string $rawBody): bool;

    /**
     * Translate a verified provider callback into a normalised event.
     * Returns null when the payload is not a delivery-status event.
     */
    public function parseCallback(array $headers, string $rawBody): ?ProviderEvent;
}
