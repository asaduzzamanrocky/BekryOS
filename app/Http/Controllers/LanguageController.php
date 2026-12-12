<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Support\Display;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    /** Works before signing in too, where only the device remembers the choice. */
    public function __invoke(Request $request): Response
    {
        $data = $request->validate(['locale' => ['required', Rule::in(Display::LOCALES)]]);

        $request->user()?->preferences->fill($data)->save();
        Cookie::queue(Cookie::forever(SetLocale::COOKIE, $data['locale']));

        return response()->noContent();
    }
}
