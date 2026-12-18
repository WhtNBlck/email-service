<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Public liveness/readiness probe for the API. No authentication required.
 */
final class HealthController
{
    public function __invoke(): JsonResponse
    {
        $database = 'ok';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $database = 'unavailable';
        }

        $healthy = $database === 'ok';

        return response()->json([
            'service' => config('app.name'),
            'status' => $healthy ? 'ok' : 'degraded',
            'api_version' => 'v1',
            'database' => $database,
            'provider' => config('email.provider'),
            'time' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
