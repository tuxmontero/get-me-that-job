<?php

namespace Database\Factories;

use App\Enums\RoleFamily;
use App\Enums\Seniority;
use App\Enums\TargetStatus;
use App\Enums\WorkMode;
use App\Models\CandidateProfile;
use App\Models\Target;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Target> */
class TargetFactory extends Factory
{
    protected $model = Target::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'candidate_profile_id' => fn (array $attributes): int => CandidateProfile::query()->firstOrCreate(
                ['user_id' => $attributes['user_id']],
                [
                    'name' => 'Perfil principal',
                    'role_family' => RoleFamily::Sre,
                    'default_language' => 'es',
                    'is_default' => true,
                ],
            )->id,
            'company_name' => fake()->company(),
            'company_website' => 'https://'.fake()->domainName(),
            'role_title' => 'Senior Site Reliability Engineer',
            'role_family' => RoleFamily::Sre,
            'seniority' => Seniority::Senior,
            'location' => 'Amsterdam, Netherlands',
            'work_mode' => WorkMode::Hybrid,
            'job_posting_url' => 'https://example.test/jobs/sre',
            'job_description' => fake()->paragraphs(4, true),
            'process_language' => 'en',
            'target_ready_date' => now()->addWeeks(6)->toDateString(),
            'priority' => 3,
            'status' => TargetStatus::Researching,
            'template_key' => 'sre-devops-platform',
        ];
    }
}
