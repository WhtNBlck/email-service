<?php

namespace Tests\Feature\Api\V1;

use App\Models\Application;
use App\Models\EmailDelivery;
use App\Services\Applications\ApplicationProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_uses_application_sender_override(): void
    {
        Queue::fake();

        config([
            'email.providers.smtp.config.from_address' => 'global@example.com',
            'email.providers.smtp.config.from_name' => 'Email Service',
        ]);

        $provisioned = app(ApplicationProvisioner::class)->provision(
            'Daily Planner',
            [Application::ABILITY_SEND_EMAIL],
            'daily-planner',
            'whtnblck.dev@gmail.com',
            'Daily Planner',
        );

        $this->withHeaders([
            'X-App-Id' => $provisioned->application->key_id,
            'X-App-Secret' => $provisioned->plainSecret,
        ])->postJson('/api/v1/emails', [
            'to' => 'person@example.com',
            'subject' => 'Hello',
            'html' => '<p>Hello</p>',
        ])->assertStatus(202);

        $delivery = EmailDelivery::withoutGlobalScope('application')->firstOrFail();

        $this->assertSame('whtnblck.dev@gmail.com', $delivery->from_email);
        $this->assertSame('Daily Planner', $delivery->from_name);
    }

    public function test_submission_falls_back_to_global_sender_without_override(): void
    {
        Queue::fake();

        config([
            'email.providers.smtp.config.from_address' => 'global@example.com',
            'email.providers.smtp.config.from_name' => 'Email Service',
        ]);

        $provisioned = app(ApplicationProvisioner::class)->provision(
            'Plain App',
            [Application::ABILITY_SEND_EMAIL],
        );

        $this->withHeaders([
            'X-App-Id' => $provisioned->application->key_id,
            'X-App-Secret' => $provisioned->plainSecret,
        ])->postJson('/api/v1/emails', [
            'to' => 'person@example.com',
            'subject' => 'Hello',
            'html' => '<p>Hello</p>',
        ])->assertStatus(202);

        $delivery = EmailDelivery::withoutGlobalScope('application')->firstOrFail();

        $this->assertSame('global@example.com', $delivery->from_email);
        $this->assertSame('Email Service', $delivery->from_name);
    }
}
