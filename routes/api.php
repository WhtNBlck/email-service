<?php

use App\Http\Controllers\Api\V1\ApplicationController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Email Service API — /api/v1
|--------------------------------------------------------------------------
|
| Setup phase: only the public health probe and the authenticated identity
| self-check are implemented. Planned endpoint groups are documented in
| api.md and intentionally left unimplemented until the delivery pipeline
| is built.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('health', HealthController::class)->name('health');

    Route::middleware('application')->group(function (): void {
        Route::get('application', ApplicationController::class)->name('application.show');

        // --- Planned (NOT implemented in setup) --------------------------------
        // POST   emails                      ability:email:send
        // GET    templates                   ability:templates:read
        // POST   templates                   ability:templates:write
        // GET    templates/{template}        ability:templates:read
        // GET    deliveries/{delivery}       ability:deliveries:read
        // GET    deliveries/{delivery}/status ability:deliveries:read
    });

    // --- Provider callbacks (NOT implemented in setup) ------------------------
    // POST provider/callbacks/{provider}   — signature verification supplied by owner
});
