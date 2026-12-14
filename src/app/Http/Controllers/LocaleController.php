<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('app.supported_locales', [])), 404);

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        $redirect = $request->query('redirect', '/');

        if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        return redirect()->to($redirect);
    }
}
