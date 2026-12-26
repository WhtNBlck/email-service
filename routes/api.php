<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\EmailController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Email Service API — /api/v1
|--------------------------------------------------------------------------
|
| Implemented: public health probe, authenticated identity self-check and
| email submission intake (queued delivery via SendEmailJob). Planned
| template/delivery retrieval endpoints are documented in api.md.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', HealthController::class)->name('health');

    Route::middleware('application')->group(function (): void {
        Route::get('application', ApplicationController::class)->name('application.show');
        Route::post('emails', [EmailController::class, 'store'])
            ->middleware('ability:email:send')
            ->name('emails.store');

        // --- Planned (NOT implemented yet) ------------------------------------
        // GET    templates                   ability:templates:read
        // POST   templates                   ability:templates:write
        // GET    templates/{template}        ability:templates:read
        // GET    deliveries/{delivery}       ability:deliveries:read
        // GET    deliveries/{delivery}/status ability:deliveries:read
    });

    // --- Provider callbacks (NOT implemented yet) ----------------------------
    // POST provider/callbacks/{provider}   — signature verification supplied by owner
});
