<?php

use App\Http\Controllers\Admin\ApplicationController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\StatusController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\TestEmailController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::get('/admin/login', [AuthController::class, 'create'])->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('admin.login.store');

Route::middleware('dashboard')->group(function (): void {
    Route::get('/admin', DashboardController::class)->name('admin.dashboard');
    Route::post('/admin/test-email', TestEmailController::class)
        ->middleware('throttle:5,1')
        ->name('admin.test-email');
    Route::post('/admin/logout', [AuthController::class, 'destroy'])->name('admin.logout');
    Route::get('/admin/status', StatusController::class)->name('admin.status');
    Route::get('/admin/deliveries', [DeliveryController::class, 'index'])->name('admin.deliveries.index');
    Route::get('/admin/deliveries/{delivery}', [DeliveryController::class, 'show'])->name('admin.deliveries.show');
    Route::get('/admin/applications', [ApplicationController::class, 'index'])->name('admin.applications.index');
    Route::get('/admin/templates', [TemplateController::class, 'index'])->name('admin.templates.index');
    Route::get('/admin/templates/{template}', [TemplateController::class, 'show'])->name('admin.templates.show');
});
