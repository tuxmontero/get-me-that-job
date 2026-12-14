<?php

namespace App\Http\Controllers;

use App\Models\CandidateProfile;
use App\Models\Target;
use App\Support\WorkContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkContextController extends Controller
{
    public function profile(Request $request, ?CandidateProfile $profile = null): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        if ($profile !== null) {
            abort_unless((int) $profile->user_id === (int) $user->id, 403);
        }

        app(WorkContext::class)->setProfile($profile);

        return $this->redirect($request);
    }

    public function target(Request $request, ?Target $target = null): RedirectResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 403);

        if ($target !== null) {
            abort_unless((int) $target->user_id === (int) $user->id, 403);
        }

        app(WorkContext::class)->setTarget($target);

        return $this->redirect($request);
    }

    protected function redirect(Request $request): RedirectResponse
    {
        $redirect = $request->query('redirect', '/');

        if (! is_string($redirect) || ! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/';
        }

        return redirect()->to($redirect);
    }
}
