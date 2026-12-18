<?php

namespace App\Models\Concerns;

use App\Models\Application;
use App\Support\ApplicationContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Guarantees every query for a tenant-owned model is restricted to the
 * authenticated application, and new rows always belong to that application.
 *
 * Isolation is enforced at the ORM layer so one consuming application can
 * never read or write another application's records.
 */
trait BelongsToApplication
{
    public static function bootBelongsToApplication(): void
    {
        static::addGlobalScope('application', function (Builder $builder): void {
            $builder->where(
                $builder->getModel()->getTable().'.application_id',
                app(ApplicationContext::class)->id()
            );
        });

        static::creating(function (Model $model): void {
            if ($model->getAttribute('application_id') === null) {
                $model->setAttribute('application_id', app(ApplicationContext::class)->id());
            }
        });
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
