<?php

namespace App\Services\Email\Exceptions;

use RuntimeException;

/**
 * Thrown when a delivery is attempted while no real email provider adapter
 * is configured (the owner has not supplied provider documentation yet).
 */
final class ProviderNotConfiguredException extends RuntimeException
{
    public static function forDriver(string $driver): self
    {
        return new self(
            "Email provider driver [{$driver}] is not configured. ".
            'Supply the provider API documentation and implement the adapter first.'
        );
    }
}
