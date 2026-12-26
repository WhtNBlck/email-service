<?php

namespace App\Services\Email;

use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Contracts\ProviderResult;
use App\Services\Email\Providers\ProviderManager;

/**
 * One-off provider probe used by the artisan command and the admin dashboard.
 * Acceptance means the provider took the message, not that it was delivered.
 */
final class TestEmailSender
{
    public function __construct(private readonly ProviderManager $providers) {}

    public function send(string $to, string $subject = 'Email Service Test Email'): ProviderResult
    {
        $fromEmail = (string) (config('email.providers.smtp.config.from_address') ?: config('mail.from.address', 'no-reply@example.com'));
        $fromName = (string) (config('email.providers.smtp.config.from_name') ?: config('mail.from.name', config('app.name')));
        $provider = $this->providers->default();

        return $provider->send(new ProviderMessage(
            fromEmail: $fromEmail,
            fromName: $fromName,
            toEmail: $to,
            toName: null,
            replyTo: null,
            subject: $subject,
            htmlBody: '<p>Hello! This is a test email from <strong>'.e((string) config('app.name')).'</strong>.</p>',
            textBody: 'Hello! This is a test email from '.config('app.name').'.',
        ));
    }
}
