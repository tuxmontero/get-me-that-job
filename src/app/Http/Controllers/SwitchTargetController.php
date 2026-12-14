<?php

namespace App\Http\Controllers;

use App\Models\Target;
use App\Support\ActiveTarget;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchTargetController extends Controller
{
    public function __invoke(Request $request, Target $target): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);
        abort_unless((int) $target->user_id === (int) $user->id, 403);

        app(ActiveTarget::class)->set($target);

        $redirect = $request->query('redirect', '/');

        if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        return redirect()->to($redirect);
    }
}
