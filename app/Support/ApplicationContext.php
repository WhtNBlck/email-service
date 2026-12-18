<?php

namespace App\Support;

use App\Models\Application;

/**
 * Holds the authenticated consuming application for the current request.
 *
 * Bound as a scoped singleton by AppServiceProvider and filled by the
 * AuthenticateApplication middleware. Tenant-scoped models rely on it to
 * isolate every query to the calling application.
 */
final class ApplicationContext
{
    private ?Application $application = null;

    public function set(Application $application): void
    {
        $this->application = $application;
    }

    public function clear(): void
    {
        $this->application = null;
    }

    public function has(): bool
    {
        return $this->application !== null;
    }

    public function application(): Application
    {
        if ($this->application === null) {
            throw new \RuntimeException(
                'No authenticated application in context. '.
                'This operation must run inside an authenticated API request.'
            );
        }

        return $this->application;
    }

    public function id(): int
    {
        return $this->application()->id;
    }
}
