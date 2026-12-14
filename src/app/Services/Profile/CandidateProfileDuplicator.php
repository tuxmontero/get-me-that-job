<?php

namespace App\Services\Profile;

use App\Models\CandidateProfile;
use Illuminate\Support\Facades\DB;

class CandidateProfileDuplicator
{
    public function duplicate(CandidateProfile $profile): CandidateProfile
    {
        return DB::transaction(function () use ($profile): CandidateProfile {
            $copy = CandidateProfile::query()->create([
                'user_id' => $profile->user_id,
                'name' => $profile->name.' (copia)',
                'role_family' => $profile->role_family,
                'headline' => $profile->headline,
                'summary' => $profile->summary,
                'default_language' => $profile->default_language,
                'is_default' => false,
                'color' => $profile->color,
                'icon' => $profile->icon,
                'years_experience' => $profile->years_experience,
                'current_role' => $profile->current_role,
                'location' => $profile->location,
                'work_authorization' => $profile->work_authorization,
                'links' => $profile->links,
                'preferred_study_days' => $profile->preferred_study_days,
                'languages' => $profile->languages,
                'cv_text' => $profile->cv_text,
            ]);

            foreach ($profile->cvs as $cv) {
                $attributes = $cv->replicate()->toArray();
                unset($attributes['id'], $attributes['candidate_profile_id'], $attributes['created_at'], $attributes['updated_at']);
                $copy->cvs()->create($attributes);
            }

            foreach ($profile->experiences as $experience) {
                $copy->experiences()->attach($experience->id, [
                    'order' => (int) $experience->pivot?->getAttribute('order'),
                    'highlight' => (bool) $experience->pivot?->getAttribute('highlight'),
                ]);
            }

            foreach ($profile->stories as $story) {
                $copy->stories()->attach($story->id, [
                    'order' => (int) $story->pivot?->getAttribute('order'),
                    'highlight' => (bool) $story->pivot?->getAttribute('highlight'),
                ]);
            }

            foreach ($profile->portfolioProjects as $project) {
                $copy->portfolioProjects()->attach($project->id, [
                    'order' => (int) $project->pivot?->getAttribute('order'),
                    'highlight' => (bool) $project->pivot?->getAttribute('highlight'),
                ]);
            }

            return $copy;
        });
    }
}
