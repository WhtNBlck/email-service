<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardSnapshot;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function __invoke(DashboardSnapshot $snapshot): View
    {
        return view('admin.dashboard', [
            'health' => $snapshot->health(),
            'stats' => $snapshot->stats(),
        ]);
    }
}
