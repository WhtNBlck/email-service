<?php

namespace App\Http\Middleware;

use App\Models\Application;
use App\Services\Applications\ApplicationProvisioner;
use App\Support\ApplicationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Authenticates a consuming application from the X-App-Id / X-App-Secret
 * headers and binds it to the request-scoped ApplicationContext.
 */
final class AuthenticateApplication
{
    public function __construct(private readonly ApplicationContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->clear();

        $keyId = $request->header('X-App-Id');
        $secret = $request->header('X-App-Secret');

        if (! is_string($keyId) || $keyId === '' || ! is_string($secret) || $secret === '') {
            return $this->failure('missing_credentials', 'X-App-Id and X-App-Secret headers are required.', 401);
        }

        $application = Application::query()->where('key_id', $keyId)->first();

        if ($application === null || ! hash_equals($application->secret_hash, ApplicationProvisioner::hashSecret($secret))) {
            return $this->failure('invalid_credentials', 'Application credentials are invalid.', 401);
        }

        if (! $application->is_active) {
            return $this->failure('application_inactive', 'This application is inactive.', 403);
        }

        $this->context->set($application);
        $application->forceFill(['last_used_at' => now()])->saveQuietly();

        try {
            return $next($request);
        } finally {
            $this->context->clear();
        }
    }

    private function failure(string $code, string $message, int $status): Response
    {
        return response()->json(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
