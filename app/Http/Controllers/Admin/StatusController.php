<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardSnapshot;
use Illuminate\Http\JsonResponse;

final class StatusController extends Controller
{
    public function __invoke(DashboardSnapshot $snapshot): JsonResponse
    {
        return response()->json([
            'health' => $snapshot->health(),
            'stats' => $snapshot->stats(),
        ]);
    }
}
