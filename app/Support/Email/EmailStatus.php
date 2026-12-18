<?php

namespace App\Support\Email;

/**
 * Delivery lifecycle statuses owned by the Email Service.
 *
 * IMPORTANT: "submitted" only means the provider accepted the request.
 * "delivered" and "bounced" may only be set from verified provider feedback.
 */
enum EmailStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Submitted = 'submitted';
    case Delivered = 'delivered';
    case Bounced = 'bounced';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending — accepted by the API, queued for processing',
            self::Processing => 'Processing — a worker is preparing it for the provider',
            self::Submitted => 'Submitted to provider — accepted, delivery not yet proven',
            self::Delivered => 'Delivered — confirmed by verified provider feedback',
            self::Bounced => 'Bounced — confirmed by verified provider feedback',
            self::Failed => 'Failed — could not be submitted (or retries exhausted)',
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Delivered, self::Bounced, self::Failed => true,
            default => false,
        };
    }

    /**
     * Allowed state transitions. A "processing" record may also be reset to
     * "pending" when a worker dies (stale processing timeout).
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Processing, self::Failed],
            self::Processing => [self::Pending, self::Submitted, self::Failed],
            self::Submitted => [self::Delivered, self::Bounced, self::Failed],
            self::Delivered, self::Bounced, self::Failed => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status) => $status->value, self::cases());
    }
}
