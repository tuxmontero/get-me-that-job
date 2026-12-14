<?php

namespace App\Services\Skills;

use App\Models\Skill;
use Illuminate\Support\Collection;

class SkillSearch
{
    /** @return Collection<int, Skill> */
    public function search(string $term, int $limit = 50): Collection
    {
        $term = trim($term);

        if ($term === '') {
            return Skill::query()->orderBy('slug')->limit($limit)->get();
        }

        $like = '%'.mb_strtolower($term).'%';

        return Skill::query()
            ->where(function ($query) use ($like): void {
                $query->whereRaw('LOWER(CAST(name AS TEXT)) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(CAST(aliases AS TEXT)) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(slug) LIKE ?', [$like]);
            })
            ->orderBy('slug')
            ->limit($limit)
            ->get();
    }
}
