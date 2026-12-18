<?php

namespace App\Models;

use App\Models\Concerns\BelongsToApplication;
use Illuminate\Database\Eloquent\Model;

/**
 * A template owned by one consuming application.
 *
 * @property int $id
 * @property int $application_id
 * @property string $slug
 * @property string $name
 * @property string $subject
 * @property string $html_body
 * @property string|null $text_body
 * @property array<string, mixed>|null $variables
 * @property bool $is_active
 */
class EmailTemplate extends Model
{
    use BelongsToApplication;

    protected $fillable = [
        'application_id',
        'slug',
        'name',
        'subject',
        'html_body',
        'text_body',
        'variables',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
