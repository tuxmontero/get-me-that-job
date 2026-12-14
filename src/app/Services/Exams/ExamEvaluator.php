<?php

namespace App\Services\Exams;

use App\Models\AiRun;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Services\Ai\AiCredential;
use App\Services\Ai\AiRunner;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Exceptions\AiNotConfiguredException;
use App\Services\Ai\LlmMessage;
use App\Services\Ai\PromptRepository;

class ExamEvaluator
{
    public function __construct(
        protected AiRunner $runner,
        protected PromptRepository $prompts,
        protected AiCredential $credentials,
    ) {}

    public function queue(ExamAnswer $answer, ExamSession $session): ?AiRun
    {
        $user = $session->user;

        if ($user === null || ! $this->credentials->configured($user)) {
            return null;
        }

        $question = $answer->question;
        $version = $this->prompts->latestVersion('exam_evaluator');
        $locale = in_array($session->language, ['es', 'en'], true) ? $session->language : 'es';
        $prompt = $this->prompts->prompt('exam_evaluator', $version, $locale);
        $schema = $this->prompts->schema('exam_evaluator', $version);

        try {
            return $this->runner->createRun(
                user: $user,
                task: 'ExamEvaluator',
                messages: [
                    new LlmMessage('system', $prompt),
                    new LlmMessage('user', json_encode([
                        'question' => $question->prompt,
                        'type' => $question->type->value,
                        'reference_answer' => $question->reference_answer,
                        'key_points' => $question->key_points,
                        'answer' => $answer->answer,
                        'language' => $session->language,
                    ], JSON_THROW_ON_ERROR)),
                ],
                target: $session->target,
                promptVersion: $version,
                jsonSchema: $schema,
            );
        } catch (AiNotConfiguredException) {
            return null;
        }
    }

    public function apply(AiRun $run, ExamAnswer $answer): void
    {
        $parsed = $run->response['parsed'] ?? null;

        if (! is_array($parsed)) {
            throw new AiException('ExamEvaluator completed without a parsed response.');
        }

        $answer->update([
            'ai_score' => max(0, min(5, (float) ($parsed['score'] ?? 0))),
            'rubric_breakdown' => [
                'score' => $parsed['score'] ?? null,
                'level' => $parsed['level'] ?? null,
                'rubric' => 'exam_evaluator',
                'version' => $run->prompt_version,
                'model' => $run->model,
            ],
            'covered_points' => is_array($parsed['covered_points'] ?? null) ? $parsed['covered_points'] : [],
            'missing_points' => is_array($parsed['missing_points'] ?? null) ? $parsed['missing_points'] : [],
            'misconceptions' => is_array($parsed['misconceptions'] ?? null) ? $parsed['misconceptions'] : [],
            'follow_ups' => is_string($parsed['follow_up'] ?? null) && $parsed['follow_up'] !== '' ? [$parsed['follow_up']] : [],
            'feedback' => $parsed['feedback'] ?? null,
        ]);
    }

    public function markFailed(ExamAnswer $answer, string $error): void
    {
        $answer->update([
            'rubric_breakdown' => [
                'error' => mb_substr($error, 0, 500),
                'rubric' => 'exam_evaluator',
            ],
        ]);
    }
}
