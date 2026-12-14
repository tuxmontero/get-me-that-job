<?php

namespace App\Support;

use App\Models\Target;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Throwable;

class ActiveTarget
{
    public function id(): ?int
    {
        return $this->get()?->id;
    }

    public function get(): ?Target
    {
        $user = Auth::user();

        if (! $user) {
            return null;
        }

        $id = $this->sessionValue();

        if ($id !== null) {
            $target = $user->targets()->whereKey($id)->first();

            if ($target) {
                return $target;
            }
        }

        $target = $user->targets()->latest('id')->first();

        if ($target) {
            $this->set($target);
        }

        return $target;
    }

    public function set(Target $target): void
    {
        if (Auth::id() !== null && (int) $target->user_id !== (int) Auth::id()) {
            abort(403);
        }

        $this->putSessionValue((int) $target->getKey());
    }

    public function clear(): void
    {
        try {
            session()->forget('active_target_id');
        } catch (Throwable) {
            // Sessions are not available in every console context.
        }
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function scope(Builder $query): Builder
    {
        $id = $this->id();

        return $id === null
            ? $query->whereRaw('1 = 0')
            : $query->where('target_id', $id);
    }

    protected function sessionValue(): ?int
    {
        try {
            $value = session('active_target_id');

            return is_numeric($value) ? (int) $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    protected function putSessionValue(int $id): void
    {
        try {
            session()->put('active_target_id', $id);
        } catch (Throwable) {
            // Sessions are not available in every console context.
        }
    }
}
