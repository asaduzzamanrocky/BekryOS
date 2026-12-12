<?php

namespace App\Http\Controllers;

use App\Services\Branding;
use App\Support\Display;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PosController extends Controller
{
    /** The POS is its own app, so it gets here what Inertia shares with the other pages. */
    public function __invoke(Request $request, Branding $branding): View
    {
        $user = $request->user();

        return view('pos', [
            'config' => [
                'locale' => app()->getLocale(),
                'banglaDigits' => Display::current()->banglaDigits,
                'translations' => (object) Display::messages(),
                'user' => $user->only(['id', 'name']),
                'bakery' => [
                    'name' => $branding->name(),
                    'logo' => $branding->logoUrl(),
                    'initials' => $branding->initials(),
                ],
                'canOpenOffice' => $user->can('view-reports'),
                'preferences' => $user->preferences->only([
                    'theme', 'sound_enabled', 'sound_volume', 'bangla_digits',
                ]),
            ],
        ]);
    }
}
