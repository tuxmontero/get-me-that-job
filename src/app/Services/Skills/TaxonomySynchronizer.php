<?php

namespace App\Services\Skills;

use App\Enums\SkillCategory;
use App\Models\Skill;
use App\Services\Templates\TemplateRepository;
use Illuminate\Support\Facades\DB;

class TaxonomySynchronizer
{
    public function __construct(protected TemplateRepository $templates) {}

    public function sync(): int
    {
        $count = 0;

        DB::transaction(function () use (&$count): void {
            foreach ($this->templates->all() as $definition) {
                $skills = $definition['skills'] ?? [];

                if (is_array($skills)) {
                    $count += $this->syncLevel($skills, null);
                }
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $skills
     */
    protected function syncLevel(array $skills, ?int $parentId): int
    {
        $count = 0;

        foreach ($skills as $row) {
            if (! is_array($row) || ! isset($row['slug'], $row['name'], $row['category'])) {
                continue;
            }

            $category = SkillCategory::tryFrom((string) $row['category']);

            if ($category === null) {
                continue;
            }

            $skill = Skill::query()->updateOrCreate(
                ['slug' => (string) $row['slug']],
                [
                    'name' => $row['name'],
                    'category' => $category,
                    'parent_id' => $parentId,
                    'aliases' => is_array($row['aliases'] ?? null) ? $row['aliases'] : [],
                ],
            );

            $count++;

            if (is_array($row['children'] ?? null)) {
                $count += $this->syncLevel($row['children'], (int) $skill->id);
            }
        }

        return $count;
    }
}
