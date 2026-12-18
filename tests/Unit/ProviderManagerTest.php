<?php

namespace Tests\Unit;

use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Exceptions\ProviderNotConfiguredException;
use App\Services\Email\Providers\NullProvider;
use App\Services\Email\Providers\ProviderManager;
use Tests\TestCase;

class ProviderManagerTest extends TestCase
{
    public function test_default_driver_is_the_null_provider(): void
    {
        $manager = app(ProviderManager::class);

        $this->assertInstanceOf(NullProvider::class, $manager->default());
        $this->assertSame('null', $manager->default()->name());
        $this->assertFalse($manager->default()->supportsCallbacks());
    }

    public function test_null_provider_refuses_to_send(): void
    {
        $manager = app(ProviderManager::class);

        $message = new ProviderMessage(
            fromEmail: 'no-reply@example.com',
            fromName: 'Email Service',
            toEmail: 'user@example.com',
            toName: null,
            replyTo: null,
            subject: 'Test',
            htmlBody: '<p>Test</p>',
            textBody: 'Test',
        );

        $this->expectException(ProviderNotConfiguredException::class);

        $manager->default()->send($message);
    }

    public function test_unknown_driver_name_fails_loudly(): void
    {
        $manager = app(ProviderManager::class);

        $this->expectException(ProviderNotConfiguredException::class);

        $manager->driver('not-a-real-provider');
    }
}
