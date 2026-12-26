<?php

namespace App\Services\Applications;

use App\Models\Application;
use Illuminate\Support\Str;

/**
 * Creates consuming-application credentials.
 *
 * Only the hash of the secret is persisted; the plain secret is returned once
 * so it can be handed to the consuming application's owners securely.
 */
final class ApplicationProvisioner
{
    private const KEY_PREFIX = 'ems_app_';

    private const SECRET_BYTES = 48;

    /**
     * @param  list<string>  $abilities
     */
    public function provision(
        string $name,
        array $abilities = [Application::ABILITY_SEND_EMAIL],
        ?string $slug = null,
        ?string $fromEmail = null,
        ?string $fromName = null,
    ): ProvisionedApplication {
        $secret = bin2hex(random_bytes(self::SECRET_BYTES));
        $fromEmail = $fromEmail !== null ? trim($fromEmail) : null;
        $fromName = $fromName !== null ? trim($fromName) : null;

        $application = Application::create([
            'name' => $name,
            'from_email' => $fromEmail !== '' ? $fromEmail : null,
            'from_name' => $fromName !== '' ? $fromName : null,
            'slug' => $this->uniqueSlug($slug ?: $name),
            'key_id' => self::KEY_PREFIX.Str::lower(Str::random(24)),
            'secret_hash' => self::hashSecret($secret),
            'abilities' => array_values(array_unique($abilities)),
            'is_active' => true,
        ]);

        return new ProvisionedApplication($application, $secret);
    }

    public static function hashSecret(string $secret): string
    {
        return hash('sha256', $secret);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'application';
        $slug = $base;
        $suffix = 2;

        while (Application::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
