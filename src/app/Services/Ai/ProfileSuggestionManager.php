<?php

namespace App\Services\Ai;

use App\Enums\SkillCategory;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\ProfileSuggestion;
use App\Models\Skill;
use App\Models\UserSkill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileSuggestionManager
{
    public function accept(ProfileSuggestion $suggestion): void
    {
        DB::transaction(function () use ($suggestion): void {
            if ($suggestion->kind === 'experience') {
                $this->acceptExperience($suggestion);
            } elseif ($suggestion->kind === 'skill') {
                $this->acceptSkill($suggestion);
            }

            $suggestion->update(['status' => 'accepted', 'reviewed_at' => now()]);
        });
    }

    public function discard(ProfileSuggestion $suggestion): void
    {
        $suggestion->update(['status' => 'discarded', 'reviewed_at' => now()]);
    }

    protected function acceptExperience(ProfileSuggestion $suggestion): void
    {
        $profile = CandidateProfile::query()->firstOrCreate(
            ['user_id' => $suggestion->user_id],
            ['headline' => null, 'summary' => null],
        );

        $payload = $suggestion->payload;

        $experience = ProfileExperience::query()->create([
            'user_id' => $suggestion->user_id,
            'company' => (string) ($payload['company'] ?? ''),
            'role' => (string) ($payload['role'] ?? ''),
            'start_date' => filled($payload['start_date'] ?? null) ? $payload['start_date'] : null,
            'end_date' => filled($payload['end_date'] ?? null) ? $payload['end_date'] : null,
            'description' => $payload['description'] ?? null,
            'achievements' => $payload['achievements'] ?? null,
            'technologies' => is_array($payload['technologies'] ?? null) ? $payload['technologies'] : [],
        ]);

        $profile->experiences()->syncWithoutDetaching([
            $experience->id => ['order' => $profile->experiences()->count() + 1, 'highlight' => true],
        ]);
    }

    protected function acceptSkill(ProfileSuggestion $suggestion): void
    {
        $payload = $suggestion->payload;
        $name = trim((string) ($payload['name'] ?? ''));

        if ($name === '') {
            return;
        }

        $slug = Str::slug($name);
        $category = SkillCategory::tryFrom((string) ($payload['category'] ?? '')) ?? SkillCategory::Tool;

        $skill = Skill::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => ['es' => $name, 'en' => $name],
                'category' => $category,
                'aliases' => [],
            ],
        );

        UserSkill::query()->updateOrCreate(
            ['user_id' => $suggestion->user_id, 'skill_id' => $skill->id],
            [
                'level' => max(0, min(4, (int) ($payload['level'] ?? 1))),
                'evidence' => $payload['evidence'] ?? null,
                'last_assessed_on' => now()->toDateString(),
                'source' => 'ai_suggested',
            ],
        );
    }
}
