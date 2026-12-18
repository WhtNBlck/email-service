<?php

namespace App\Services\Applications;

use App\Models\Application;

/**
 * Result of provisioning an application: the model plus its plain secret.
 * The plain secret is only available at creation time and is never stored.
 */
final readonly class ProvisionedApplication
{
    public function __construct(
        public Application $application,
        public string $plainSecret,
    ) {}
}
