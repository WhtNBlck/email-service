<?php

namespace Tests\Feature;

use App\Models\EmailTemplate;
use App\Services\Applications\ApplicationProvisioner;
use App\Support\ApplicationContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ApplicationIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_templates_are_scoped_to_the_authenticated_application(): void
    {
        $provisioner = app(ApplicationProvisioner::class);
        $appA = $provisioner->provision('App A')->application;
        $appB = $provisioner->provision('App B')->application;

        $context = app(ApplicationContext::class);

        $context->set($appA);
        $templateA = EmailTemplate::create([
            'slug' => 'welcome',
            'name' => 'Welcome',
            'subject' => 'Welcome',
            'html_body' => '<p>Hi</p>',
        ]);

        $this->assertSame($appA->id, $templateA->application_id);

        $context->set($appB);
        $this->assertCount(0, EmailTemplate::query()->get());
        $this->assertNull(EmailTemplate::query()->find($templateA->id));

        $templateB = EmailTemplate::create([
            'slug' => 'welcome',
            'name' => 'Welcome B',
            'subject' => 'Welcome',
            'html_body' => '<p>Hi B</p>',
        ]);
        $this->assertSame($appB->id, $templateB->application_id);

        $context->set($appA);
        $this->assertCount(1, EmailTemplate::query()->get());
        $this->assertSame($templateA->id, EmailTemplate::query()->first()->id);
    }

    public function test_querying_tenant_models_without_context_fails(): void
    {
        app(ApplicationContext::class)->clear();

        $this->expectException(RuntimeException::class);

        EmailTemplate::query()->get();
    }
}
