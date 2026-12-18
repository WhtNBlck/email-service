<?php

namespace App\Services\Email\Providers;

use App\Services\Email\Contracts\EmailProviderInterface;
use App\Services\Email\Exceptions\ProviderNotConfiguredException;
use Illuminate\Contracts\Container\Container;

/**
 * Resolves the configured email provider adapter from config/email.php.
 *
 * Supported driver names live under config('email.providers'). An unknown or
 * unconfigured driver fails loudly rather than pretending to send mail.
 */
final class ProviderManager
{
    /** @var array<string, EmailProviderInterface> */
    private array $resolved = [];

    public function __construct(private readonly Container $container) {}

    public function driver(?string $name = null): EmailProviderInterface
    {
        $name ??= (string) (config('email.provider') ?: 'null');

        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        $definition = config("email.providers.{$name}");

        if (! is_array($definition) || empty($definition['driver'])) {
            throw ProviderNotConfiguredException::forDriver($name);
        }

        $driverClass = $definition['driver'];

        if (! class_exists($driverClass)) {
            throw ProviderNotConfiguredException::forDriver($name);
        }

        return $this->resolved[$name] = $this->container->make($driverClass);
    }

    public function default(): EmailProviderInterface
    {
        return $this->driver();
    }
}
