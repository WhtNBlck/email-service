<?php

namespace Tests\Feature\Api\V1;

use App\Models\Application;
use App\Services\Applications\ApplicationProvisioner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_endpoint_requires_credentials(): void
    {
        $this->getJson('/api/v1/application')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'missing_credentials');
    }

    public function test_application_endpoint_rejects_invalid_credentials(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $provisioned = $provisioner->provision('Planner App');

        $this->getJson('/api/v1/application', [
            'X-App-Id' => $provisioned->application->key_id,
            'X-App-Secret' => 'not-the-secret',
        ])->assertStatus(401)
            ->assertJsonPath('error.code', 'invalid_credentials');
    }

    public function test_application_endpoint_accepts_valid_credentials(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $provisioned = $provisioner->provision(
            'Planner App',
            [Application::ABILITY_SEND_EMAIL],
            null,
            'daily@example.com',
            'Daily Planner',
        );

        $response = $this->getJson('/api/v1/application', [
            'X-App-Id' => $provisioned->application->key_id,
            'X-App-Secret' => $provisioned->plainSecret,
        ]);

        $response->assertOk()
            ->assertJsonPath('application.name', 'Planner App')
            ->assertJsonPath('application.from_email', 'daily@example.com')
            ->assertJsonPath('application.from_name', 'Daily Planner')
            ->assertJsonPath('application.key_id', $provisioned->application->key_id)
            ->assertJsonPath('application.abilities', [Application::ABILITY_SEND_EMAIL]);

        $this->assertNotNull($provisioned->application->fresh()->last_used_at);
    }

    public function test_application_can_be_provisioned_with_sender_override_from_command(): void
    {
        $this->artisan('email:application:create', [
            'name' => 'Daily Planner',
            '--slug' => 'daily-planner',
            '--abilities' => 'email:send',
            '--from-email' => 'daily@example.com',
            '--from-name' => 'Daily Planner',
        ])->assertSuccessful();

        $application = Application::query()->where('slug', 'daily-planner')->firstOrFail();

        $this->assertSame('daily@example.com', $application->from_email);
        $this->assertSame('Daily Planner', $application->from_name);
        $this->assertSame([Application::ABILITY_SEND_EMAIL], $application->abilities);
    }

    public function test_provisioning_rejects_invalid_sender_email(): void
    {
        $this->artisan('email:application:create', [
            'name' => 'Bad Sender',
            '--from-email' => 'not-an-email',
        ])->assertFailed();

        $this->assertDatabaseMissing('applications', ['name' => 'Bad Sender']);
    }

    public function test_application_endpoint_rejects_inactive_application(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $provisioned = $provisioner->provision('Planner App');
        $provisioned->application->forceFill(['is_active' => false])->save();

        $this->getJson('/api/v1/application', [
            'X-App-Id' => $provisioned->application->key_id,
            'X-App-Secret' => $provisioned->plainSecret,
        ])->assertStatus(403)
            ->assertJsonPath('error.code', 'application_inactive');
    }

    public function test_secret_is_never_stored_in_plain_text(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $provisioned = $provisioner->provision('Planner App');

        $stored = Application::query()->findOrFail($provisioned->application->id);

        $this->assertNotSame($provisioned->plainSecret, $stored->secret_hash);
        $this->assertSame(ApplicationProvisioner::hashSecret($provisioned->plainSecret), $stored->secret_hash);
    }
}
