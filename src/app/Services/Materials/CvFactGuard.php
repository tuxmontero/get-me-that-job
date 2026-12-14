<?php

namespace App\Services\Materials;

use App\Models\Target;

class CvFactGuard
{
    /** @var array<int, string> */
    protected array $allowedHeadings = [
        'summary', 'experience', 'skills', 'languages', 'links', 'profile', 'resumen', 'experiencia',
        'habilidades', 'idiomas', 'enlaces', 'perfil', 'present', 'actual', 'education', 'educacion',
        'technologies', 'tecnologias', 'achievements', 'logros', 'role', 'cargo', 'puesto', 'company',
        'compania', 'linkedin', 'github', 'gitlab',
    ];

    public function isSafe(string $content, Target $target): bool
    {
        return $this->violations($content, $target) === [];
    }

    /** @return array<int, string> */
    public function violations(string $content, Target $target): array
    {
        $corpus = mb_strtolower($this->corpus($target));
        $violations = [];

        // Every number in the CV must already exist in the profile or the target.
        preg_match_all('/\b\d+(?:\.\d+)?\b/u', $content, $numbers);
        foreach (array_unique($numbers[0] ?? []) as $number) {
            if (! str_contains($corpus, mb_strtolower($number))) {
                $violations[] = $number;
            }
        }

        preg_match_all('/[\w.+-]+@[\w.-]+\.[\w.]+/u', $content, $emails);
        foreach (array_unique($emails[0] ?? []) as $email) {
            if (! str_contains($corpus, mb_strtolower($email))) {
                $violations[] = $email;
            }
        }

        preg_match_all('#https?://[^\s)]+#u', $content, $urls);
        foreach (array_unique($urls[0] ?? []) as $url) {
            if (! str_contains($corpus, mb_strtolower($url))) {
                $violations[] = $url;
            }
        }

        // Proper-noun sequences (companies, schools, products) must come from the source.
        preg_match_all('/\b[\p{Lu}][\p{L}\p{N}]+(?:[ \t]+[\p{Lu}][\p{L}\p{N}]+)*/u', $content, $entities);
        foreach (array_unique($entities[0] ?? []) as $entity) {
            $lower = mb_strtolower($entity);
            if (in_array($lower, $this->allowedHeadings, true) || mb_strlen($entity) < 3) {
                continue;
            }
            if (! str_contains($corpus, $lower)) {
                $violations[] = $entity;
            }
        }

        return array_values(array_unique($violations));
    }

    protected function corpus(Target $target): string
    {
        $profile = $target->candidateProfile;
        $user = $target->user;
        $parts = [
            (string) $user?->name,
            (string) $target->company_name,
            (string) $target->role_title,
            (string) $target->location,
            (string) $profile->headline,
            (string) $profile->summary,
            (string) $profile->current_role,
            (string) $profile->location,
            (string) $profile->work_authorization,
            (string) $profile->cv_text,
            (string) $profile->years_experience,
            json_encode($profile->links ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '',
            json_encode($profile->languages ?? [], JSON_UNESCAPED_UNICODE) ?: '',
        ];

        foreach ($profile->experiences ?? [] as $experience) {
            $parts[] = implode(' ', array_filter([
                $experience->company,
                $experience->role,
                $experience->start_date?->toDateString(),
                $experience->end_date?->toDateString(),
                $experience->description,
                $experience->achievements,
                implode(' ', is_array($experience->technologies) ? $experience->technologies : []),
            ]));
        }

        return implode(' ', $parts);
    }
}
