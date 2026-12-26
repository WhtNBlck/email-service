<?php

namespace App\Console\Commands;

use App\Services\Applications\ApplicationProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Provisions a consuming application and prints its credentials once.
 * Usage: php artisan email:application:create "Planner App" --abilities=email:send
 */
final class CreateApplicationCommand extends Command
{
    protected $signature = 'email:application:create
                            {name : Display name of the consuming application}
                            {--slug= : Optional URL slug (defaults to a slug of the name)}
                            {--abilities=email:send : Comma separated abilities granted to the application}
                            {--from-email= : Optional per-application sender email address}
                            {--from-name= : Optional per-application sender display name}';

    protected $description = 'Provision a consuming application and print its X-App-Id / X-App-Secret credentials (secret shown once)';

    public function handle(ApplicationProvisioner $provisioner): int
    {
        $name = (string) $this->argument('name');
        $slug = $this->option('slug') ?: null;
        $fromEmail = $this->option('from-email');
        $fromEmail = is_string($fromEmail) && trim($fromEmail) !== '' ? trim($fromEmail) : null;
        $fromName = $this->option('from-name');
        $fromName = is_string($fromName) && trim($fromName) !== '' ? trim($fromName) : null;

        if ($fromEmail !== null) {
            $validator = Validator::make(
                ['from_email' => $fromEmail],
                ['from_email' => ['string', 'email', 'max:254']],
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return self::FAILURE;
            }
        }

        if ($fromName !== null && mb_strlen($fromName) > 255) {
            $this->error('The from-name may not be greater than 255 characters.');

            return self::FAILURE;
        }

        $abilities = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($this->option('abilities') ?: 'email:send'))
        )));

        $provisioned = $provisioner->provision(
            $name,
            $abilities,
            is_string($slug) ? $slug : null,
            $fromEmail,
            $fromName,
        );

        $this->info('Application provisioned.');
        $this->table(['Field', 'Value'], [
            ['ID', (string) $provisioned->application->id],
            ['Name', $provisioned->application->name],
            ['Slug', $provisioned->application->slug],
            ['From email', (string) ($provisioned->application->from_email ?? '')],
            ['From name', (string) ($provisioned->application->from_name ?? '')],
            ['X-App-Id', $provisioned->application->key_id],
            ['X-App-Secret', $provisioned->plainSecret],
            ['Abilities', implode(', ', $provisioned->application->abilities)],
        ]);
        $this->warn('Store the secret now: only its hash is stored and it cannot be recovered later.');

        return self::SUCCESS;
    }
}
