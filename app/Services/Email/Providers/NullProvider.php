<?php

namespace App\Services\Email\Providers;

use App\Services\Email\Contracts\EmailProviderInterface;
use App\Services\Email\Contracts\ProviderEvent;
use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Contracts\ProviderResult;
use App\Services\Email\Exceptions\ProviderNotConfiguredException;

/**
 * Default provider driver used until the owner supplies the real provider.
 * It refuses to send anything so no email is ever silently lost or faked.
 */
final class NullProvider implements EmailProviderInterface
{
    public function name(): string
    {
        return 'null';
    }

    public function send(ProviderMessage $message): ProviderResult
    {
        throw ProviderNotConfiguredException::forDriver($this->name());
    }

    public function supportsCallbacks(): bool
    {
        return false;
    }

    public function verifyCallback(array $headers, string $rawBody): bool
    {
        return false;
    }

    public function parseCallback(array $headers, string $rawBody): ?ProviderEvent
    {
        return null;
    }
}
