<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Belongs to the person rather than to a bakery, so it is not tenant scoped.
 *
 * @property string|null $locale
 * @property string|null $theme
 * @property bool $sound_enabled
 * @property int $sound_volume
 * @property bool $bangla_digits
 */
class UserPreference extends Model
{
    protected $fillable = [
        'locale',
        'theme',
        'sound_enabled',
        'sound_volume',
        'bangla_digits',
    ];

    protected $attributes = [
        'sound_enabled' => true,
        'sound_volume' => 40,
        'bangla_digits' => false,
    ];

    protected function casts(): array
    {
        return [
            'sound_enabled' => 'boolean',
            'sound_volume' => 'integer',
            'bangla_digits' => 'boolean',
        ];
    }
}
