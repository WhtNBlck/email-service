<?php

namespace App\Services\Email\Providers;

use App\Services\Email\Contracts\EmailProviderInterface;
use App\Services\Email\Contracts\ProviderEvent;
use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Contracts\ProviderResult;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Standards-based SMTP adapter.
 *
 * Works with any SMTP endpoint: local test inboxes (e.g. Mailpit on
 * 127.0.0.1:1025, Mailtrap sandboxes) and production SMTP relays — only
 * EMAIL_SMTP_* environment values change between environments.
 *
 * SMTP provides no delivery/bounce callbacks, so accepted messages stop at
 * the `submitted` status (provider accepted), never `delivered`.
 */
final class SmtpProvider implements EmailProviderInterface
{
    public function name(): string
    {
        return 'smtp';
    }

    public function send(ProviderMessage $message): ProviderResult
    {
        $config = (array) config('email.providers.smtp.config', []);

        $host = (string) ($config['host'] ?? '');

        if ($host === '') {
            return ProviderResult::rejected(
                'smtp_not_configured',
                'SMTP host is not configured. Set EMAIL_SMTP_HOST in .env.'
            );
        }

        $messageFromEmail = trim((string) $message->fromEmail);
        $messageFromName = trim((string) ($message->fromName ?? ''));
        $fromEmail = $messageFromEmail !== '' ? $messageFromEmail : (string) ($config['from_address'] ?? '');
        $fromName = $messageFromName !== '' ? $messageFromName : (string) ($config['from_name'] ?? '');

        if ($message->htmlBody === '' && ($message->textBody ?? '') === '') {
            return ProviderResult::rejected('empty_body', 'The message has no HTML or text body.');
        }

        $transport = $this->transport($config);

        $email = (new Email())
            ->from(new Address($fromEmail, $fromName))
            ->to(new Address($message->toEmail, $message->toName ?? ''))
            ->subject($message->subject);

        if ($message->replyTo !== null && $message->replyTo !== '') {
            $email->replyTo($message->replyTo);
        }

        if ($message->textBody !== null && $message->textBody !== '') {
            $email->text($message->textBody);
        }

        if ($message->htmlBody !== '') {
            $email->html($message->htmlBody);
        }

        foreach ($message->headers as $name => $value) {
            $email->getHeaders()->addTextHeader((string) $name, (string) $value);
        }

        try {
            $sent = $transport->send($email);
        } catch (TransportExceptionInterface $e) {
            return ProviderResult::rejected('smtp_transport_error', $e->getMessage());
        } catch (\Throwable $e) {
            return ProviderResult::rejected('smtp_send_failed', $e->getMessage());
        }

        $messageId = $sent?->getMessageId();
        $providerMessageId = $messageId !== null && $messageId !== ''
            ? trim($messageId, '<>')
            : null;

        return ProviderResult::accepted($providerMessageId, [
            'transport' => 'smtp',
            'host' => $host,
            'port' => (int) ($config['port'] ?? 587),
        ]);
    }

    public function supportsCallbacks(): bool
    {
        return false;
    }

    public function verifyCallback(array $headers, string $rawBody): bool
    {
        return false;
    }

    public function parseCallback(array $headers, string $rawBody): ?ProviderEvent
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function transport(array $config): EsmtpTransport
    {
        $encryption = (string) ($config['encryption'] ?? 'auto');
        $tls = match (strtolower($encryption)) {
            'tls', 'starttls' => true,
            'none', 'plain' => false,
            default => null,
        };

        $transport = new EsmtpTransport(
            (string) $config['host'],
            (int) ($config['port'] ?? 587),
            $tls,
        );

        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');

        if ($username !== '') {
            $transport->setUsername($username);
            $transport->setPassword($password);
        }

        $stream = $transport->getStream();
        if ($stream instanceof SocketStream) {
            $stream->setTimeout((float) ($config['timeout'] ?? 30));
        }

        return $transport;
    }
}
