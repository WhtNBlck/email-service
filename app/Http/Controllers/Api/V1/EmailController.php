<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\SendEmailRequest;
use App\Jobs\SendEmailJob;
use App\Models\Application;
use App\Models\EmailDelivery;
use App\Models\EmailDeliveryEvent;
use App\Models\EmailTemplate;
use App\Support\ApplicationContext;
use App\Support\Email\EmailStatus;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Email submission intake (ability: email:send).
 *
 * Accepts inline subject/html/text or an application-scoped template slug,
 * persists a `pending` delivery, queues SendEmailJob and answers 202.
 * Replaying the same Idempotency-Key returns the existing record.
 */
final class EmailController
{
    public function __construct(private readonly ApplicationContext $context) {}

    public function store(SendEmailRequest $request): JsonResponse
    {
        $application = $this->context->application();
        $data = $request->validated();

        $idempotencyKey = Str::limit((string) ($request->header('Idempotency-Key') ?: Str::uuid()), 191, '');

        $existing = EmailDelivery::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existing !== null) {
            return $this->accepted($existing);
        }

        $template = $this->resolveTemplate($data);

        [$subject, $htmlBody, $textBody] = $this->resolveContent($data, $template);

        $delivery = $this->createDelivery($application, $idempotencyKey, $data, $subject, $htmlBody, $textBody, $template?->id);

        return $this->accepted($delivery);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveTemplate(array $data): ?EmailTemplate
    {
        $slug = $data['template'] ?? null;

        if (! is_string($slug) || $slug === '') {
            return null;
        }

        $template = EmailTemplate::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();

        if ($template === null) {
            throw ValidationException::withMessages([
                'template' => 'No active template found for this application.',
            ]);
        }

        return $template;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string, 1: string, 2: string}
     */
    private function resolveContent(array $data, ?EmailTemplate $template): array
    {
        $variables = (array) ($data['variables'] ?? []);

        $interpolate = static fn (string $value): string => preg_replace_callback(
            '/\{\{\s*([\w.-]+)\s*\}\}/',
            static fn (array $matches): string => (string) ($variables[$matches[1]] ?? ''),
            $value,
        ) ?? $value;

        $subject = (string) ($data['subject'] ?? $template?->subject ?? '');
        $htmlBody = (string) ($data['html'] ?? $template?->html_body ?? '');
        $textBody = (string) ($data['text'] ?? $template?->text_body ?? '');

        $subject = trim($interpolate($subject));
        $htmlBody = $interpolate($htmlBody);
        $textBody = $textBody !== '' ? $interpolate($textBody) : trim(strip_tags($htmlBody));

        if ($subject === '') {
            throw ValidationException::withMessages(['subject' => 'A subject is required.']);
        }

        if ($htmlBody === '' && $textBody === '') {
            throw ValidationException::withMessages([
                'html' => 'An HTML or text body is required.',
            ]);
        }

        if ($textBody === '') {
            $textBody = trim(strip_tags($htmlBody));
        }

        return [$subject, $htmlBody, $textBody];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createDelivery(
        Application $application,
        string $idempotencyKey,
        array $data,
        string $subject,
        string $htmlBody,
        string $textBody,
        ?int $templateId,
    ): EmailDelivery {
        $applicationId = $application->id;
        $defaultFromAddress = (string) (config('email.providers.smtp.config.from_address') ?: config('mail.from.address'));
        $defaultFromName = (string) (config('email.providers.smtp.config.from_name') ?: config('mail.from.name'));
        $applicationFromAddress = trim((string) ($application->from_email ?? ''));
        $applicationFromName = trim((string) ($application->from_name ?? ''));
        $fromAddress = $applicationFromAddress !== '' ? $applicationFromAddress : $defaultFromAddress;
        $fromName = $applicationFromName !== '' ? $applicationFromName : $defaultFromName;

        try {
            $delivery = EmailDelivery::create([
                'application_id' => $applicationId,
                'template_id' => $templateId,
                'idempotency_key' => $idempotencyKey,
                'to_email' => (string) $data['to'],
                'to_name' => $data['to_name'] ?? null,
                'from_email' => $fromAddress !== '' ? $fromAddress : 'no-reply@localhost',
                'from_name' => $fromName !== '' ? $fromName : null,
                'reply_to' => $data['reply_to'] ?? null,
                'subject' => $subject,
                'payload' => [
                    'html_body' => $htmlBody,
                    'text_body' => $textBody,
                    'headers' => [],
                    'metadata' => (array) ($data['metadata'] ?? []),
                ],
                'status' => EmailStatus::Pending,
                'provider' => (string) config('email.provider'),
                'queued_at' => now(),
            ]);
        } catch (QueryException $e) {
            // Concurrent replay of the same Idempotency-Key: return the winner.
            if ((string) $e->getCode() === '23000') {
                $existing = EmailDelivery::query()->where('idempotency_key', $idempotencyKey)->first();

                if ($existing !== null) {
                    return $existing;
                }
            }

            throw $e;
        }

        EmailDeliveryEvent::create([
            'application_id' => $applicationId,
            'delivery_id' => $delivery->id,
            'event_type' => 'queued',
            'payload' => [
                'idempotency_key' => $idempotencyKey,
                'to' => $delivery->to_email,
                'subject' => $delivery->subject,
            ],
            'occurred_at' => now(),
        ]);

        SendEmailJob::dispatch($delivery->id);

        return $delivery;
    }

    private function accepted(EmailDelivery $delivery): JsonResponse
    {
        return response()->json([
            'id' => $delivery->id,
            'status' => $delivery->status->value,
        ], 202);
    }
}
