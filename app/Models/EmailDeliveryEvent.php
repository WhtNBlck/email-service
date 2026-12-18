<?php

namespace App\Models;

use App\Models\Concerns\BelongsToApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Append-only delivery log entry (status changes, provider feedback, errors).
 *
 * @property int $id
 * @property int $application_id
 * @property int $delivery_id
 * @property string $event_type
 * @property string|null $provider_event_id
 * @property array<string, mixed> $payload
 * @property \Illuminate\Support\Carbon|null $occurred_at
 */
class EmailDeliveryEvent extends Model
{
    use BelongsToApplication;

    protected $fillable = [
        'application_id',
        'delivery_id',
        'event_type',
        'provider_event_id',
        'payload',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(EmailDelivery::class, 'delivery_id');
    }
}
