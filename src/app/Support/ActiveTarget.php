<?php

namespace App\Support;

use App\Models\Target;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class ActiveTarget
{
    public function id(): ?int
    {
        return $this->get()?->id;
    }

    public function get(): ?Target
    {
        return app(WorkContext::class)->target();
    }

    public function set(Target $target): void
    {
        app(WorkContext::class)->setTarget($target);

        try {
            session()->put('active_target_id', $target->id);
        } catch (Throwable) {
            // Sessions are not available in every console context.
        }
    }

    public function clear(): void
    {
        app(WorkContext::class)->setTarget(null);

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
}
