<?php

namespace App\Services\Materials;

use App\Enums\MaterialType;
use App\Models\Application;
use App\Models\ApplicationMaterial;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\Target;
use Illuminate\Support\Collection;

class MaterialsWriter
{
    public function __construct(
        protected KeywordCoverage $coverage,
        protected CvFactGuard $guard,
    ) {}

    public function generate(Target $target, MaterialType $type, string $locale = 'es'): ApplicationMaterial
    {
        $content = $this->content($target, $type, $locale);
        $coverage = $type === MaterialType::Cv ? $this->coverage->analyse($target, $content, $locale) : null;

        if ($type === MaterialType::Cv && ! $this->guard->isSafe($content, $target)) {
            $coverage['guard'] = 'blocked';
            $content = $this->cv($target, $locale);
        }

        $version = 1 + (int) ApplicationMaterial::query()
            ->where('target_id', $target->id)
            ->where('type', $type->value)
            ->where('language', $locale)
            ->max('version');

        return ApplicationMaterial::query()->create([
            'target_id' => $target->id,
            'user_id' => $target->user_id,
            'type' => $type,
            'language' => $locale,
            'content' => $content,
            'version' => $version,
            'keyword_coverage' => $coverage,
            'status' => 'draft',
        ]);
    }

    public function content(Target $target, MaterialType $type, string $locale = 'es'): string
    {
        return match ($type) {
            MaterialType::Cv => $this->cv($target, $locale),
            MaterialType::CoverLetter => $this->coverLetter($target, $locale),
            MaterialType::LinkedinSummary => $this->linkedinSummary($target, $locale),
            MaterialType::ElevatorPitch => $this->pitch($target, $locale),
            MaterialType::Email => $this->applicationEmail($target, $locale),
        };
    }

    public function cv(Target $target, string $locale = 'es'): string
    {
        $profile = $target->candidateProfile;
        $user = $target->user;
        $lines = [];

        $lines[] = '# '.($user->name ?? $profile->name ?? '');
        if ($profile->headline) {
            $lines[] = $profile->headline;
        }

        $meta = array_filter(array_merge(
            [$profile->location, $profile->work_authorization],
            $this->links($profile),
            $this->languages($profile),
        ));
        if ($meta !== []) {
            $lines[] = implode(' · ', $meta);
        }

        $lines[] = '';
        $lines[] = '## '.__('materials.cv.summary', [], $locale);
        $lines[] = $profile->summary ?? '';
        $lines[] = '';

        $lines[] = '## '.__('materials.cv.experience', [], $locale);
        foreach ($this->rankedExperiences($target) as $experience) {
            $title = trim((string) $experience->role);
            $company = trim((string) $experience->company);
            $lines[] = '### '.($title !== '' ? $title : __('materials.cv.role', [], $locale)).($company !== '' ? ' — '.$company : '');
            $dates = $this->dates($experience);
            if ($dates !== '') {
                $lines[] = $dates;
            }
            foreach ($this->bullets($experience) as $bullet) {
                $lines[] = '- '.$bullet;
            }
            if (is_array($experience->technologies) && $experience->technologies !== []) {
                $lines[] = '- '.__('materials.cv.tech', ['list' => implode(', ', array_map('strval', $experience->technologies))], $locale);
            }
            $lines[] = '';
        }

        $skills = $this->skills($profile);
        if ($skills !== []) {
            $lines[] = '## '.__('materials.cv.skills', [], $locale);
            $lines[] = implode(' · ', $skills);
            $lines[] = '';
        }

        return trim(implode("\n", $lines))."\n";
    }

    public function coverLetter(Target $target, string $locale = 'es'): string
    {
        $profile = $target->candidateProfile;
        $user = $target->user;
        $covered = $this->coveredRequirements($target, $this->cv($target, $locale));
        $experiences = $this->rankedExperiences($target)->take(2);

        $lines = [
            __('materials.cover.greeting', [], $locale),
            '',
            __('materials.cover.opening', [
                'role' => $target->role_title,
                'company' => $target->company_name,
            ], $locale),
            '',
            (string) ($profile->summary ?? ''),
            '',
            __('materials.cover.evidence', [], $locale),
        ];

        foreach ($experiences as $experience) {
            $lines[] = '- '.$experience->role.' — '.$experience->company.': '.$this->firstBullet($experience);
        }

        if ($covered !== []) {
            $lines[] = '';
            $lines[] = __('materials.cover.requirements', [], $locale);
            foreach (array_slice($covered, 0, 4) as $requirement) {
                $lines[] = '- '.$requirement;
            }
        }

        $lines[] = '';
        $lines[] = __('materials.cover.closing', [], $locale);
        $lines[] = '';
        $lines[] = (string) ($user->name ?? '');

        return trim(implode("\n", $lines))."\n";
    }

    public function linkedinSummary(Target $target, string $locale = 'es'): string
    {
        $profile = $target->candidateProfile;
        $skills = $this->skills($profile);

        $lines = [
            (string) ($profile->headline ?? ''),
            '',
            (string) ($profile->summary ?? ''),
        ];

        if ($skills !== []) {
            $lines[] = '';
            $lines[] = __('materials.linkedin.skills', ['list' => implode(', ', $skills)], $locale);
        }

        $lines[] = '';
        $lines[] = __('materials.linkedin.target', [
            'role' => $target->role_title,
            'company' => $target->company_name,
        ], $locale);

        return trim(implode("\n", $lines))."\n";
    }

    public function pitch(Target $target, string $locale = 'es'): string
    {
        $profile = $target->candidateProfile;
        $experiences = $this->rankedExperiences($target)->take(2);

        $parts = [
            __('materials.pitch.intro', [
                'role' => $profile->current_role ?? $profile->headline ?? '',
                'years' => $profile->years_experience !== null ? (string) $profile->years_experience : '',
                'target' => $target->role_title,
                'company' => $target->company_name,
            ], $locale),
        ];

        foreach ($experiences as $experience) {
            $parts[] = __('materials.pitch.experience', [
                'role' => $experience->role,
                'company' => $experience->company,
                'achievement' => $this->firstBullet($experience),
            ], $locale);
        }

        $parts[] = __('materials.pitch.close', [], $locale);

        return trim(implode(' ', array_filter($parts)))."\n";
    }

    public function applicationEmail(Target $target, string $locale = 'es'): string
    {
        $user = $target->user;

        $lines = [
            __('materials.email.subject', [
                'role' => $target->role_title,
                'company' => $target->company_name,
            ], $locale),
            '',
            __('materials.email.greeting', [], $locale),
            '',
            __('materials.email.body', [
                'role' => $target->role_title,
                'company' => $target->company_name,
            ], $locale),
            '',
            __('materials.email.closing', [], $locale),
            (string) ($user->name ?? ''),
        ];

        return trim(implode("\n", $lines))."\n";
    }

    public function followUpEmail(Application $application, string $locale = 'es'): string
    {
        $target = $application->target;
        $user = $target->user;

        $lines = [
            __('materials.follow_up.subject', [
                'role' => $target->role_title ?? '',
            ], $locale),
            '',
            __('materials.email.greeting', [], $locale),
            '',
            __('materials.follow_up.body', [
                'role' => $target->role_title ?? '',
                'company' => $target->company_name ?? '',
                'date' => $application->applied_on?->toFormattedDateString() ?? '',
            ], $locale),
            '',
            __('materials.email.closing', [], $locale),
            (string) ($user->name ?? ''),
        ];

        return trim(implode("\n", $lines))."\n";
    }

    public function thankYouEmail(Target $target, string $locale = 'es'): string
    {
        $user = $target->user;
        $lines = [
            __('materials.thank_you.subject', ['company' => $target->company_name], $locale),
            '',
            __('materials.email.greeting', [], $locale),
            '',
            __('materials.thank_you.body', [
                'role' => $target->role_title,
                'company' => $target->company_name,
            ], $locale),
            '',
            __('materials.email.closing', [], $locale),
            (string) ($user->name ?? ''),
        ];

        return trim(implode("\n", $lines))."\n";
    }

    /** @return array{added: array<int, string>, removed: array<int, string>} */
    public function diffAgainstBase(Target $target, string $adapted, string $locale = 'es'): array
    {
        $base = (string) ($target->candidateProfile->cvs()->latest('version')->value('extracted_text')
            ?? $target->candidateProfile->cv_text
            ?? '');

        $baseLines = array_values(array_filter(array_map('trim', preg_split('/\R/', $base) ?: [])));
        $adaptedLines = array_values(array_filter(array_map('trim', preg_split('/\R/', $adapted) ?: [])));

        return [
            'added' => array_values(array_diff($adaptedLines, $baseLines)),
            'removed' => array_values(array_diff($baseLines, $adaptedLines)),
        ];
    }

    /** @return Collection<int, ProfileExperience> */
    protected function rankedExperiences(Target $target): Collection
    {
        $terms = $this->targetTerms($target);
        $experiences = $target->candidateProfile->experiences;

        return $experiences->sortByDesc(function (ProfileExperience $experience) use ($terms): int {
            $haystack = mb_strtolower(implode(' ', array_filter([
                $experience->role,
                $experience->company,
                $experience->description,
                $experience->achievements,
                implode(' ', is_array($experience->technologies) ? $experience->technologies : []),
            ])));

            $score = 0;
            foreach ($terms as $term) {
                $score += str_contains($haystack, $term) ? 1 : 0;
            }

            return $score;
        })->values();
    }

    /** @return array<int, string> */
    protected function targetTerms(Target $target): array
    {
        $terms = [];
        foreach ($target->requirements()->with('skill')->get() as $requirement) {
            foreach ($this->coverage->terms($requirement) as $term) {
                $terms[$term] = true;
            }
        }

        return array_keys($terms);
    }

    /** @return array<int, string> */
    protected function bullets(ProfileExperience $experience): array
    {
        $text = trim(((string) $experience->description)."\n".((string) $experience->achievements));
        $lines = preg_split('/\R|•/u', $text) ?: [];
        $bullets = [];

        foreach ($lines as $line) {
            $line = trim(preg_replace('/^[-*\s]+/', '', $line) ?? $line);
            if ($line !== '') {
                $bullets[] = $line;
            }
        }

        return $bullets;
    }

    protected function firstBullet(ProfileExperience $experience): string
    {
        return $this->bullets($experience)[0] ?? (string) $experience->role;
    }

    protected function dates(ProfileExperience $experience): string
    {
        $start = $experience->start_date?->format('Y-m');
        $end = $experience->end_date?->format('Y-m');

        if ($start === null && $end === null) {
            return '';
        }

        return trim(($start ?? '').' – '.($end ?? '')).' ';
    }

    /** @return array<int, string> */
    protected function links(?CandidateProfile $profile): array
    {
        $links = [];
        foreach (is_array($profile->links) ? $profile->links : [] as $link) {
            if (is_array($link)) {
                $label = (string) ($link['label'] ?? '');
                $url = (string) ($link['url'] ?? '');
                if ($url !== '') {
                    $links[] = $label !== '' ? $label.': '.$url : $url;
                }
            }
        }

        return $links;
    }

    /** @return array<int, string> */
    protected function languages(?CandidateProfile $profile): array
    {
        $languages = [];
        foreach (is_array($profile->languages) ? $profile->languages : [] as $language) {
            if (is_array($language)) {
                $code = (string) ($language['code'] ?? '');
                $level = (string) ($language['level'] ?? '');
                if ($code !== '') {
                    $languages[] = trim($code.' '.$level);
                }
            }
        }

        return $languages;
    }

    /** @return array<int, string> */
    protected function skills(?CandidateProfile $profile): array
    {
        $skills = [];
        foreach ($profile->experiences ?? [] as $experience) {
            foreach (is_array($experience->technologies) ? $experience->technologies : [] as $technology) {
                $skills[mb_strtolower((string) $technology)] = (string) $technology;
            }
        }

        return array_values($skills);
    }

    /** @return array<int, string> */
    protected function coveredRequirements(Target $target, string $cv): array
    {
        $coverage = $this->coverage->analyse($target, $cv);

        return array_map(fn (array $item): string => (string) $item['requirement'], $coverage['present']);
    }
}
