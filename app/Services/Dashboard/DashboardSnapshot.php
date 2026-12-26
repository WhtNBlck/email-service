<?php

namespace App\Services\Dashboard;

use App\Models\Application;
use App\Models\EmailDelivery;
use App\Models\EmailTemplate;
use App\Support\Email\EmailStatus;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Cross-application health and queue stats for the admin dashboard.
 * Callers must not set ApplicationContext; tenant scopes are removed here.
 */
final class DashboardSnapshot
{
    /**
     * @return array{
     *     service: string,
     *     status: string,
     *     api_version: string,
     *     database: string,
     *     provider: string,
     *     time: string
     * }
     */
    public function health(): array
    {
        $database = 'ok';

        try {
            DB::connection()->getPdo();
        } catch (Throwable) {
            $database = 'unavailable';
        }

        return [
            'service' => (string) config('app.name'),
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'api_version' => 'v1',
            'database' => $database,
            'provider' => (string) config('email.provider'),
            'time' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array{
     *     deliveries_by_status: array<string, int>,
     *     applications: int,
     *     templates: int,
     *     queue_backlog: int,
     *     failed_jobs: int,
     *     stale_processing: int,
     *     oldest_pending_age_seconds: int|null
     * }
     */
    public function stats(): array
    {
        $counts = [];
        foreach (EmailStatus::cases() as $status) {
            $counts[$status->value] = EmailDelivery::withoutGlobalScope('application')
                ->where('status', $status->value)
                ->count();
        }

        $timeout = (int) config('email.processing.timeout_seconds', 300);
        $staleBefore = now()->subSeconds($timeout);

        $oldestPending = EmailDelivery::withoutGlobalScope('application')
            ->where('status', EmailStatus::Pending->value)
            ->orderBy('queued_at')
            ->value('queued_at');

        $queue = (string) config('email.queue.name');

        return [
            'deliveries_by_status' => $counts,
            'applications' => Application::query()->count(),
            'templates' => EmailTemplate::withoutGlobalScope('application')->count(),
            'queue_backlog' => (int) DB::table('jobs')->where('queue', $queue)->count(),
            'failed_jobs' => (int) DB::table('failed_jobs')->count(),
            'stale_processing' => EmailDelivery::withoutGlobalScope('application')
                ->where('status', EmailStatus::Processing->value)
                ->where('processing_at', '<', $staleBefore)
                ->count(),
            'oldest_pending_age_seconds' => $oldestPending === null
                ? null
                : (int) now()->diffInSeconds($oldestPending, true),
        ];
    }
}
