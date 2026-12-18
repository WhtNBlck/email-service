<?php

namespace App\Models;

use App\Models\Concerns\BelongsToApplication;
use App\Support\Email\EmailStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One email delivery record owned by a single consuming application.
 *
 * @property int $id
 * @property int $application_id
 * @property int|null $template_id
 * @property string $idempotency_key
 * @property string $to_email
 * @property string|null $to_name
 * @property string $from_email
 * @property string|null $from_name
 * @property string|null $reply_to
 * @property string $subject
 * @property array<string, mixed> $payload
 * @property EmailStatus $status
 * @property string|null $provider
 * @property string|null $provider_message_id
 * @property int $attempts
 * @property string|null $last_error_code
 * @property string|null $last_error_message
 */
class EmailDelivery extends Model
{
    use BelongsToApplication;

    protected $fillable = [
        'application_id',
        'template_id',
        'idempotency_key',
        'to_email',
        'to_name',
        'from_email',
        'from_name',
        'reply_to',
        'subject',
        'payload',
        'status',
        'provider',
        'provider_message_id',
        'attempts',
        'last_error_code',
        'last_error_message',
        'queued_at',
        'processing_at',
        'submitted_at',
        'delivered_at',
        'bounced_at',
        'failed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'status' => EmailStatus::class,
            'attempts' => 'integer',
            'queued_at' => 'datetime',
            'processing_at' => 'datetime',
            'submitted_at' => 'datetime',
            'delivered_at' => 'datetime',
            'bounced_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class);
    }

    /** @return HasMany<EmailDeliveryEvent> */
    public function events(): HasMany
    {
        return $this->hasMany(EmailDeliveryEvent::class, 'delivery_id');
    }
}
