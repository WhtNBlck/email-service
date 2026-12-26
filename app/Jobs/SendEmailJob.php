<?php

namespace App\Jobs;

use App\Models\Application;
use App\Models\EmailDelivery;
use App\Models\EmailDeliveryEvent;
use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Exceptions\ProviderNotConfiguredException;
use App\Services\Email\Providers\ProviderManager;
use App\Support\ApplicationContext;
use App\Support\Email\EmailStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Delivers one queued email_deliveries record through the configured provider.
 *
 * Runs on the `emails` queue. State transitions are enforced with
 * EmailStatus::canTransitionTo; failures retry with backoff up to
 * EMAIL_RETRY_MAX_ATTEMPTS and then move the record to `failed`.
 */
final class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    /** @var list<int> */
    public array $backoff;

    public function __construct(public int $deliveryId)
    {
        // Must not redeclare Queueable::$afterCommit (untyped) — incompatible
        // property definitions are a PHP fatal error when the class loads.
        $this->afterCommit = true;

        $this->tries = max(1, (int) config('email.retry.max_attempts', 3));
        $backoff = array_values(array_filter(array_map(
            'intval',
            (array) config('email.retry.backoff_seconds', [60, 300, 900]),
        )));

        $this->backoff = $backoff !== [] ? $backoff : [60];
        $this->queue = (string) config('email.queue.name', 'emails');
        $this->connection = (string) config('email.queue.connection', config('queue.default', 'database'));
    }

    public function handle(): void
    {
        $delivery = EmailDelivery::withoutGlobalScope('application')->find($this->deliveryId);

        if ($delivery === null) {
            return;
        }

        if ($delivery->status->isTerminal() || $delivery->status === EmailStatus::Submitted) {
            return;
        }

        $application = Application::find($delivery->application_id);

        if ($application === null) {
            return;
        }

        $context = app(ApplicationContext::class);
        $context->set($application);

        try {
            $this->process($delivery);
        } finally {
            $context->clear();
        }
    }

    /**
     * Mark the delivery failed when the job itself is exhausted unexpectedly.
     */
    public function failed(Throwable $exception): void
    {
        $delivery = EmailDelivery::withoutGlobalScope('application')->find($this->deliveryId);

        if ($delivery === null || $delivery->status->isTerminal()) {
            return;
        }

        $this->failDelivery(
            $delivery,
            'job_failed',
            Str::limit($exception->getMessage(), 1000),
        );
    }

    private function process(EmailDelivery $delivery): void
    {
        $this->recoverStaleProcessing($delivery);

        if ($delivery->status === EmailStatus::Pending) {
            if (! $delivery->status->canTransitionTo(EmailStatus::Processing)) {
                return;
            }

            $delivery->status = EmailStatus::Processing;
            $delivery->processing_at = now();
            $delivery->attempts = $delivery->attempts + 1;
            $delivery->save();

            $this->recordEvent($delivery, 'processing', ['attempt' => $delivery->attempts]);
        }

        if ($delivery->status !== EmailStatus::Processing) {
            return;
        }

        $payload = (array) $delivery->payload;
        $html = (string) ($payload['html_body'] ?? '');
        $text = (string) ($payload['text_body'] ?? '');

        if ($text === '') {
            $text = trim(strip_tags($html));
        }

        try {
            $provider = app(ProviderManager::class)->driver();

            $result = $provider->send(new ProviderMessage(
                fromEmail: $delivery->from_email,
                fromName: $delivery->from_name,
                toEmail: $delivery->to_email,
                toName: $delivery->to_name,
                replyTo: $delivery->reply_to,
                subject: $delivery->subject,
                htmlBody: $html,
                textBody: $text,
                headers: (array) ($payload['headers'] ?? []),
                metadata: (array) ($payload['metadata'] ?? []),
            ));
        } catch (ProviderNotConfiguredException $e) {
            $this->failDelivery($delivery, 'provider_not_configured', $e->getMessage());

            return;
        } catch (Throwable $e) {
            $this->retryOrFail($delivery, 'provider_exception', Str::limit($e->getMessage(), 1000));

            return;
        }

        if (! $result->accepted) {
            $this->retryOrFail(
                $delivery,
                (string) ($result->errorCode ?? 'provider_rejected'),
                (string) Str::limit($result->errorMessage ?? 'Provider rejected the message.', 1000),
            );

            return;
        }

        $delivery->status = EmailStatus::Submitted;
        $delivery->provider = $provider->name();
        $delivery->provider_message_id = $result->providerMessageId;
        $delivery->submitted_at = now();
        $delivery->last_error_code = null;
        $delivery->last_error_message = null;
        $delivery->save();

        $this->recordEvent($delivery, 'submitted', [
            'provider' => $provider->name(),
            'provider_message_id' => $result->providerMessageId,
            'raw' => $result->raw,
        ]);
    }

    private function recoverStaleProcessing(EmailDelivery $delivery): void
    {
        if ($delivery->status !== EmailStatus::Processing || $delivery->processing_at === null) {
            return;
        }

        $timeout = (int) config('email.processing.timeout_seconds', 300);

        if ($delivery->processing_at->gte(now()->subSeconds($timeout))) {
            return;
        }

        if (! $delivery->status->canTransitionTo(EmailStatus::Pending)) {
            return;
        }

        $delivery->status = EmailStatus::Pending;
        $delivery->processing_at = null;
        $delivery->save();

        $this->recordEvent($delivery, 'stale_reset', ['timeout_seconds' => $timeout]);
    }

    private function retryOrFail(EmailDelivery $delivery, string $code, string $message): void
    {
        $delivery->last_error_code = $code;
        $delivery->last_error_message = $message;

        if ($delivery->attempts >= $this->tries) {
            $delivery->status = EmailStatus::Failed;
            $delivery->failed_at = now();
            $delivery->processing_at = null;
            $delivery->save();

            $this->recordEvent($delivery, 'failed', [
                'code' => $code,
                'message' => $message,
                'attempts' => $delivery->attempts,
            ]);

            return;
        }

        if ($delivery->status->canTransitionTo(EmailStatus::Pending)) {
            $delivery->status = EmailStatus::Pending;
            $delivery->processing_at = null;
        }

        $delivery->save();

        $this->recordEvent($delivery, 'retrying', [
            'code' => $code,
            'message' => $message,
            'attempt' => $delivery->attempts,
        ]);

        throw new RuntimeException("[{$code}] {$message}");
    }

    private function failDelivery(EmailDelivery $delivery, string $code, string $message): void
    {
        $delivery->status = EmailStatus::Failed;
        $delivery->failed_at = now();
        $delivery->processing_at = null;
        $delivery->last_error_code = $code;
        $delivery->last_error_message = $message;
        $delivery->save();

        $this->recordEvent($delivery, 'failed', [
            'code' => $code,
            'message' => $message,
            'attempts' => $delivery->attempts,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function recordEvent(EmailDelivery $delivery, string $type, array $payload = []): void
    {
        EmailDeliveryEvent::create([
            'application_id' => $delivery->application_id,
            'delivery_id' => $delivery->id,
            'event_type' => $type,
            'payload' => $payload,
            'occurred_at' => now(),
        ]);
    }
}
