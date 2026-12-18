<?php

namespace App\Http\Middleware;

use App\Support\ApplicationContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces that the authenticated application holds each required ability.
 * Usage: ->middleware('ability:email:send')
 */
final class RequireAbility
{
    public function __construct(private readonly ApplicationContext $context) {}

    public function handle(Request $request, Closure $next, string ...$abilities): Response
    {
        $application = $this->context->application();

        foreach ($abilities as $ability) {
            if (! $application->hasAbility($ability)) {
                return response()->json([
                    'error' => [
                        'code' => 'forbidden',
                        'message' => "Application is not permitted to perform [{$ability}].",
                    ],
                ], 403);
            }
        }

        return $next($request);
    }
}
