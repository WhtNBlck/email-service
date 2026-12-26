<?php

namespace App\Console\Commands;

use App\Services\Email\Exceptions\ProviderNotConfiguredException;
use App\Services\Email\TestEmailSender;
use Illuminate\Console\Command;

/**
 * Sends a one-off test email through the active email provider.
 * Usage: php artisan email:test [to]
 */
final class SendTestEmailCommand extends Command
{
    protected $signature = 'email:test
                            {to? : Recipient email address (defaults to EMAIL_TEST_RECIPIENT)}
                            {--subject=Email Service Test Email : Email subject line}';

    protected $description = 'Send a test email through the configured email provider';

    public function handle(TestEmailSender $sender): int
    {
        $to = trim((string) ($this->argument('to') ?: config('email.test_recipient', '')));

        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Provide a valid recipient email or set EMAIL_TEST_RECIPIENT in .env.');

            return self::FAILURE;
        }

        try {
            $result = $sender->send($to, (string) $this->option('subject'));
        } catch (ProviderNotConfiguredException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $result->accepted) {
            $this->error("Failed ({$result->errorCode}): {$result->errorMessage}");

            return self::FAILURE;
        }

        $this->info("Test email accepted for {$to}.");

        if ($result->providerMessageId !== null) {
            $this->line("Provider Message ID: {$result->providerMessageId}");
        }

        return self::SUCCESS;
    }
}
