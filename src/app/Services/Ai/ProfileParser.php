<?php

namespace App\Services\Ai;

use App\Jobs\ParseProfileJob;
use App\Models\AiRun;
use App\Models\ProfileSuggestion;
use App\Models\Target;
use App\Models\User;
use App\Services\Ai\Exceptions\AiException;

class ProfileParser
{
    public function __construct(
        protected AiRunner $runner,
        protected PromptRepository $prompts,
    ) {}

    public function queue(User $user, string $cvText, ?Target $target = null): AiRun
    {
        $version = $this->prompts->latestVersion('profile_parser');
        $locale = in_array($user->locale, ['es', 'en'], true) ? $user->locale : 'es';
        $prompt = $this->prompts->prompt('profile_parser', $version, $locale);
        $schema = $this->prompts->schema('profile_parser', $version);

        $run = $this->runner->queue(
            user: $user,
            task: 'ProfileParser',
            messages: [
                new LlmMessage('system', $prompt),
                new LlmMessage('user', $cvText),
            ],
            target: $target,
            promptVersion: $version,
            jsonSchema: $schema,
        );

        ParseProfileJob::dispatch($run->id)->onQueue('ai');

        return $run;
    }

    public function apply(AiRun $run): int
    {
        if ($run->task !== 'ProfileParser' || $run->status->value !== 'completed') {
            return 0;
        }

        $parsed = $run->response['parsed'] ?? null;

        if (! is_array($parsed)) {
            throw new AiException('ProfileParser completed without a parsed response.');
        }

        /** @var array<string, mixed> $parsed */
        $created = 0;

        ProfileSuggestion::query()->where('ai_run_id', $run->id)->delete();

        foreach (is_array($parsed['experiences'] ?? null) ? $parsed['experiences'] : [] as $experience) {
            if (! is_array($experience) || blank($experience['company'] ?? null) || blank($experience['role'] ?? null)) {
                continue;
            }

            ProfileSuggestion::query()->create([
                'user_id' => $run->user_id,
                'ai_run_id' => $run->id,
                'kind' => 'experience',
                'payload' => $experience,
                'status' => 'proposed',
            ]);

            $created++;
        }

        foreach (is_array($parsed['skills'] ?? null) ? $parsed['skills'] : [] as $skill) {
            if (! is_array($skill) || blank($skill['name'] ?? null)) {
                continue;
            }

            ProfileSuggestion::query()->create([
                'user_id' => $run->user_id,
                'ai_run_id' => $run->id,
                'kind' => 'skill',
                'payload' => $skill,
                'status' => 'proposed',
            ]);

            $created++;
        }

        return $created;
    }
}
