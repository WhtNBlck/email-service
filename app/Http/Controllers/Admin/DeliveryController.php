<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\EmailDelivery;
use App\Support\Email\EmailStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DeliveryController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $applicationId = $request->query('application_id');

        $query = EmailDelivery::withoutGlobalScope('application')
            ->with('application')
            ->orderByDesc('id');

        if ($status !== '' && EmailStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if (is_numeric($applicationId)) {
            $query->where('application_id', (int) $applicationId);
        }

        return view('admin.deliveries.index', [
            'deliveries' => $query->paginate(25)->withQueryString(),
            'applications' => Application::query()->orderBy('name')->get(['id', 'name']),
            'statuses' => EmailStatus::cases(),
            'filterStatus' => $status,
            'filterApplicationId' => is_numeric($applicationId) ? (int) $applicationId : null,
        ]);
    }

    public function show(int $delivery): View
    {
        $record = EmailDelivery::withoutGlobalScope('application')
            ->with([
                'application',
                'events' => function ($query): void {
                    $query->withoutGlobalScope('application')->orderBy('id');
                },
            ])
            ->findOrFail($delivery);

        return view('admin.deliveries.show', [
            'delivery' => $record,
        ]);
    }
}
