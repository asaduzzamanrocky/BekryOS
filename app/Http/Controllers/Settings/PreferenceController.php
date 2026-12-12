<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PreferenceController extends Controller
{
    public const LOCALES = ['en', 'bn'];

    /** Saves any subset, so each switch in the header and settings stands alone. */
    public function update(Request $request): Response
    {
        $data = $request->validate([
            'locale' => ['sometimes', 'required', Rule::in(self::LOCALES)],
            'theme' => ['sometimes', 'required', Rule::in(['light', 'dark', 'system'])],
            'sound_enabled' => ['sometimes', 'required', 'boolean'],
            'sound_volume' => ['sometimes', 'required', 'integer', 'between:0,100'],
            'bangla_digits' => ['sometimes', 'required', 'boolean'],
        ]);

        $request->user()->preferences->fill($data)->save();

        return response()->noContent();
    }
}
