<?php

namespace App\Services\Exams;

use App\Models\ExamTopic;
use App\Models\Skill;
use Illuminate\Support\Facades\DB;

class ExamTaxonomySynchronizer
{
    public function sync(): int
    {
        $count = 0;

        DB::transaction(function () use (&$count): void {
            $skills = Skill::query()->orderByRaw('parent_id is not null')->orderBy('id')->get();
            $topics = [];

            foreach ($skills as $skill) {
                $parent = $skill->parent_id !== null ? ($topics[$skill->parent_id] ?? null) : null;

                if ($skill->parent_id !== null && $parent === null) {
                    $parent = ExamTopic::query()->where('slug', 'skill.'.$skills->firstWhere('id', $skill->parent_id)?->slug)->first();
                }

                $topic = ExamTopic::query()->updateOrCreate(
                    ['slug' => 'skill.'.$skill->slug],
                    [
                        'parent_id' => $parent?->id,
                        'name' => $skill->name,
                        'description' => ['es' => 'Tema derivado de la taxonomía de habilidades.', 'en' => 'Topic derived from the skills taxonomy.'],
                    ],
                );

                $topic->skills()->syncWithoutDetaching([$skill->id]);

                $topics[$skill->id] = $topic;
                $count++;
            }
        });

        return $count;
    }
}
