<?php

namespace App\Support;

use App\Models\CandidateProfile;
use App\Models\Target;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class WorkContext
{
    protected ?CandidateProfile $profile = null;

    protected ?Target $target = null;

    protected bool $loaded = false;

    public function refresh(): void
    {
        $this->loaded = false;
    }

    public function profile(): ?CandidateProfile
    {
        $this->load();

        return $this->profile;
    }

    public function target(): ?Target
    {
        $this->load();

        return $this->target;
    }

    public function setProfile(?CandidateProfile $profile): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        if ($profile !== null && (int) $profile->user_id !== (int) $user->id) {
            abort(403);
        }

        $target = $this->target();

        if ($target !== null && ($profile === null || (int) $target->candidate_profile_id !== (int) $profile->id)) {
            $target = null;
        }

        $user->update([
            'active_profile_id' => $profile?->id,
            'active_target_id' => $target?->id,
        ]);

        $this->profile = $profile;
        $this->target = $target;
        $this->loaded = true;
    }

    public function setTarget(?Target $target): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        if ($target !== null && (int) $target->user_id !== (int) $user->id) {
            abort(403);
        }

        $profile = $target !== null ? $target->candidateProfile : $this->profile();

        $user->update([
            'active_profile_id' => $profile?->id,
            'active_target_id' => $target?->id,
        ]);

        $this->profile = $profile;
        $this->target = $target;
        $this->loaded = true;
    }

    public function clear(): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $user->update(['active_profile_id' => null, 'active_target_id' => null]);
        $this->profile = null;
        $this->target = null;
        $this->loaded = true;
    }

    public function isGlobal(): bool
    {
        return $this->profile() === null;
    }

    public function isProfileOnly(): bool
    {
        return $this->profile() !== null && $this->target() === null;
    }

    public function isFocus(): bool
    {
        return $this->target() !== null;
    }

    /**
     * @return Builder<Target>
     */
    public function targetsQuery(): Builder
    {
        $query = Target::query()->where('user_id', Auth::id());

        if ($this->profile() !== null) {
            $query->where('candidate_profile_id', $this->profile()->id);
        }

        if ($this->target() !== null) {
            $query->whereKey($this->target()->id);
        }

        return $query;
    }

    /** @return array<int, int> */
    public function targetIds(): array
    {
        return $this->targetsQuery()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function applyTargetScope(Builder $query, string $column = 'target_id'): Builder
    {
        if ($this->target() !== null) {
            return $query->where($column, $this->target()->id);
        }

        if ($this->profile() !== null) {
            return $query->whereHas('target', fn (Builder $targetQuery) => $targetQuery->where('candidate_profile_id', $this->profile()->id));
        }

        return $query;
    }

    /** @return array<int, int> */
    public function relevantSkillIds(): array
    {
        $target = $this->target();

        if ($target === null) {
            return [];
        }

        return $target->requirements()
            ->whereNotNull('skill_id')
            ->pluck('skill_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    protected function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $profile = $user->active_profile_id !== null
            ? $user->profiles()->whereKey($user->active_profile_id)->first()
            : null;

        $target = $user->active_target_id !== null
            ? $user->targets()->whereKey($user->active_target_id)->first()
            : null;

        if ($target !== null && $profile !== null && (int) $target->candidate_profile_id !== (int) $profile->id) {
            $target = null;
        }

        if ($target !== null) {
            $profile = $target->candidateProfile ?? $profile;
        }

        $this->profile = $profile;
        $this->target = $target;
    }
}
