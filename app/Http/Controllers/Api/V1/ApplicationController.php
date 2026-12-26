<?php

namespace App\Http\Controllers\Api\V1;

use App\Support\ApplicationContext;
use Illuminate\Http\JsonResponse;

/**
 * Authenticated self-check: lets a consuming application confirm its
 * credentials work and see its own identity and abilities.
 */
final class ApplicationController
{
    public function __construct(private readonly ApplicationContext $context) {}

    public function __invoke(): JsonResponse
    {
        $application = $this->context->application();

        return response()->json([
            'application' => [
                'id' => $application->id,
                'name' => $application->name,
                'from_email' => $application->from_email,
                'from_name' => $application->from_name,
                'slug' => $application->slug,
                'key_id' => $application->key_id,
                'abilities' => $application->abilities,
                'is_active' => $application->is_active,
                'last_used_at' => $application->last_used_at?->toIso8601String(),
            ],
        ]);
    }
}
