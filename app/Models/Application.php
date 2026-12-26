<?php

namespace App\Models;

use App\Support\Email\EmailStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A consuming application credential-holder.
 *
 * Consuming applications do not share this service's data or users: each one
 * is represented only by credentials + permissions recorded here.
 *
 * @property int $id
 * @property string $name
 * @property string|null $from_email
 * @property string|null $from_name
 * @property string $slug
 * @property string $key_id
 * @property string $secret_hash
 * @property list<string> $abilities
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $last_used_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Application extends Model
{
    public const ABILITY_SEND_EMAIL = 'email:send';

    protected $fillable = [
        'name',
        'from_email',
        'from_name',
        'slug',
        'key_id',
        'secret_hash',
        'abilities',
        'is_active',
        'last_used_at',
    ];

    protected $hidden = [
        'secret_hash',
    ];

    protected function casts(): array
    {
        return [
            'abilities' => 'array',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    public function hasAbility(string $ability): bool
    {
        return in_array($ability, $this->abilities ?? [], true);
    }

    /** @return HasMany<EmailTemplate> */
    public function templates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class);
    }

    /** @return HasMany<EmailDelivery> */
    public function deliveries(): HasMany
    {
        return $this->hasMany(EmailDelivery::class);
    }

    public function canTransitionStatus(EmailStatus $from, EmailStatus $to): bool
    {
        return $from->canTransitionTo($to);
    }
}
