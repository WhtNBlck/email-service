<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use Illuminate\View\View;

final class TemplateController extends Controller
{
    public function index(): View
    {
        $templates = EmailTemplate::withoutGlobalScope('application')
            ->with('application')
            ->orderBy('name')
            ->paginate(25);

        return view('admin.templates.index', [
            'templates' => $templates,
        ]);
    }

    public function show(int $template): View
    {
        $record = EmailTemplate::withoutGlobalScope('application')
            ->with('application')
            ->findOrFail($template);

        return view('admin.templates.show', [
            'template' => $record,
        ]);
    }
}
