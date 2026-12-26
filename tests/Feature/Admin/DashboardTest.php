<?php

namespace Tests\Feature\Admin;

use App\Models\EmailDelivery;
use App\Models\EmailDeliveryEvent;
use App\Models\EmailTemplate;
use App\Services\Applications\ApplicationProvisioner;
use App\Services\Email\Contracts\EmailProviderInterface;
use App\Services\Email\Contracts\ProviderEvent;
use App\Services\Email\Contracts\ProviderMessage;
use App\Services\Email\Contracts\ProviderResult;
use App\Support\ApplicationContext;
use App\Support\Email\EmailStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private const EMAIL = 'admin@example.com';

    private const PASSWORD = 'dashboard-plain-secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        config([
            'dashboard.admin_email' => self::EMAIL,
            'dashboard.admin_password_hash' => Hash::make(self::PASSWORD),
            'email.providers.smtp.config.password' => 'smtp-secret-value',
            'mail.mailers.smtp.password' => 'smtp-secret-value',
        ]);
    }

    public function test_guest_is_redirected_from_admin_to_login(): void
    {
        $this->get('/')->assertRedirect('/admin');
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->getJson('/admin/status')->assertUnauthorized();
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => self::EMAIL,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');

        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_login_is_denied_when_dashboard_env_is_unset(): void
    {
        config([
            'dashboard.admin_email' => '',
            'dashboard.admin_password_hash' => '',
        ]);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => self::EMAIL,
                'password' => self::PASSWORD,
            ])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');
    }

    public function test_valid_login_and_logout(): void
    {
        $this->post(route('admin.login.store'), [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk();

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_login_is_throttled(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('admin.login.store'), [
                'email' => self::EMAIL,
                'password' => 'wrong-password',
            ])->assertRedirect();
        }

        $this->post(route('admin.login.store'), [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ])->assertStatus(429);
    }

    public function test_dashboard_sends_a_test_email_through_the_provider(): void
    {
        config([
            'email.provider' => 'fake',
            'email.providers.fake' => ['driver' => FakeAcceptingProvider::class],
        ]);

        $this->post(route('admin.login.store'), [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $this->post(route('admin.test-email'), ['to' => 'person@example.com'])
            ->assertRedirect()
            ->assertSessionHas('test_email');

        $this->assertSame(1, FakeAcceptingProvider::$sent);
        $this->assertSame('person@example.com', FakeAcceptingProvider::$lastTo);
    }

    public function test_test_email_reports_unconfigured_provider_without_server_error(): void
    {
        config(['email.provider' => 'null']);

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [
                'email' => self::EMAIL,
                'password' => self::PASSWORD,
            ]);

        $this->from(route('admin.dashboard'))
            ->post(route('admin.test-email'), ['to' => 'person@example.com'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('to');

        $this->assertStringContainsString(
            'Email provider driver [null] is not configured',
            (string) session('errors')->first('to'),
        );
    }

    public function test_test_email_requires_a_recipient(): void
    {
        config(['email.test_recipient' => '']);

        $this->post(route('admin.login.store'), [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $this->from(route('admin.dashboard'))
            ->post(route('admin.test-email'), ['to' => ''])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHasErrors('to');
    }

    public function test_pages_show_cross_application_data_without_secrets(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $appA = $provisioner->provision('Planner')->application;
        $appB = $provisioner->provision('Other')->application;
        $context = app(ApplicationContext::class);

        $context->set($appA);
        $templateA = EmailTemplate::create([
            'slug' => 'welcome-a',
            'name' => 'Welcome A',
            'subject' => 'Hello A',
            'html_body' => '<p>secret-html-a</p>',
        ]);
        $deliveryA = $this->delivery($appA->id, 'alpha@example.com', 'Subject A', EmailStatus::Pending);

        $context->set($appB);
        EmailTemplate::create([
            'slug' => 'welcome-b',
            'name' => 'Welcome B',
            'subject' => 'Hello B',
            'html_body' => '<p>secret-html-b</p>',
        ]);
        $deliveryB = $this->delivery($appB->id, 'beta@example.com', 'Subject B', EmailStatus::Failed);
        $context->clear();

        EmailDeliveryEvent::withoutGlobalScope('application')->create([
            'application_id' => $appA->id,
            'delivery_id' => $deliveryA->id,
            'event_type' => 'queued',
            'payload' => ['note' => 'queued'],
            'occurred_at' => now(),
        ]);

        $this->post(route('admin.login.store'), [
            'email' => self::EMAIL,
            'password' => self::PASSWORD,
        ]);

        $dashboard = $this->get('/admin');
        $dashboard->assertOk()
            ->assertSee('pending')
            ->assertSee('failed')
            ->assertSee('api');
        $this->assertStringNotContainsString((string) $appA->secret_hash, $dashboard->getContent());

        $this->get(route('admin.deliveries.index'))
            ->assertOk()
            ->assertSee('alpha@example.com')
            ->assertSee('beta@example.com')
            ->assertDontSee('secret-html-a', false);

        $this->get(route('admin.deliveries.show', $deliveryA))
            ->assertOk()
            ->assertSee('queued')
            ->assertSee('Subject A')
            ->assertDontSee('secret-html-a', false);

        $this->get(route('admin.deliveries.show', $deliveryB))->assertOk()->assertSee('Subject B');

        $applications = $this->get(route('admin.applications.index'));
        $applications->assertOk()
            ->assertSee('Planner')
            ->assertSee('Other')
            ->assertSee($appA->key_id);
        $this->assertStringNotContainsString((string) $appA->secret_hash, $applications->getContent());
        $this->assertStringNotContainsString(self::PASSWORD, $applications->getContent());
        $this->assertStringNotContainsString((string) config('dashboard.admin_password_hash'), $applications->getContent());
        $this->assertStringNotContainsString('smtp-secret-value', $applications->getContent());

        $this->get(route('admin.templates.index'))
            ->assertOk()
            ->assertSee('Welcome A')
            ->assertSee('Welcome B')
            ->assertDontSee('secret-html-a', false);

        $this->get(route('admin.templates.show', $templateA))
            ->assertOk()
            ->assertSee('Hello A')
            ->assertDontSee('secret-html-a', false);

        $status = $this->getJson('/admin/status');
        $status->assertOk()
            ->assertJsonPath('health.api_version', 'v1')
            ->assertJsonPath('health.database', 'ok')
            ->assertJsonPath('stats.applications', 2)
            ->assertJsonPath('stats.templates', 2)
            ->assertJsonPath('stats.deliveries_by_status.pending', 1)
            ->assertJsonPath('stats.deliveries_by_status.failed', 1);
        $this->assertStringNotContainsString('smtp-secret-value', $status->getContent());
        $this->assertStringNotContainsString((string) $appA->secret_hash, $status->getContent());
    }

    private function delivery(int $applicationId, string $to, string $subject, EmailStatus $status): EmailDelivery
    {
        return EmailDelivery::withoutGlobalScope('application')->create([
            'application_id' => $applicationId,
            'idempotency_key' => $to,
            'to_email' => $to,
            'from_email' => 'from@example.com',
            'subject' => $subject,
            'payload' => ['html' => '<p>secret-html-body</p>'],
            'status' => $status,
            'queued_at' => now()->subMinutes(5),
            'failed_at' => $status === EmailStatus::Failed ? now() : null,
        ]);
    }
}

final class FakeAcceptingProvider implements EmailProviderInterface
{
    public static int $sent = 0;

    public static ?string $lastTo = null;

    public function name(): string
    {
        return 'fake';
    }

    public function send(ProviderMessage $message): ProviderResult
    {
        self::$sent++;
        self::$lastTo = $message->toEmail;

        return ProviderResult::accepted('msg-1');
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
}
