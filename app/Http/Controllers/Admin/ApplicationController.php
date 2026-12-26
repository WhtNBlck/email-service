<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use Illuminate\View\View;

final class ApplicationController extends Controller
{
    public function index(): View
    {
        $applications = Application::query()
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'slug',
                'key_id',
                'abilities',
                'is_active',
                'last_used_at',
            ]);

        return view('admin.applications.index', [
            'applications' => $applications,
        ]);
    }
}
