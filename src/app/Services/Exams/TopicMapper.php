<?php

namespace App\Services\Exams;

use App\Enums\FlashcardType;
use App\Models\AiRun;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use App\Services\Ai\AiCredential;
use App\Services\Ai\AiRunner;
use App\Services\Ai\Exceptions\AiException;
use App\Services\Ai\Exceptions\AiNotConfiguredException;
use App\Services\Ai\LlmMessage;
use App\Services\Ai\PromptRepository;

class TopicMapper
{
    public function __construct(
        protected AiRunner $runner,
        protected PromptRepository $prompts,
        protected AiCredential $credentials,
    ) {}

    public function queue(User $user, string $topic, string $level, string $locale = 'es'): ?AiRun
    {
        if (! $this->credentials->configured($user)) {
            return null;
        }

        $version = $this->prompts->latestVersion('topic_mapper');
        $locale = in_array($locale, ['es', 'en'], true) ? $locale : 'es';
        $prompt = $this->prompts->prompt('topic_mapper', $version, $locale);
        $schema = $this->prompts->schema('topic_mapper', $version);

        try {
            return $this->runner->createRun(
                user: $user,
                task: 'TopicMapper',
                messages: [
                    new LlmMessage('system', $prompt),
                    new LlmMessage('user', json_encode([
                        'topic' => $topic,
                        'starting_level' => $level,
                        'language' => $locale,
                    ], JSON_THROW_ON_ERROR)),
                ],
                promptVersion: $version,
                jsonSchema: $schema,
            );
        } catch (AiNotConfiguredException) {
            return null;
        }
    }

    public function apply(AiRun $run, User $user, string $locale = 'es'): Deck
    {
        $parsed = $run->response['parsed'] ?? null;

        if (! is_array($parsed)) {
            throw new AiException('TopicMapper completed without a parsed response.');
        }

        $deck = Deck::query()->create([
            'user_id' => $user->id,
            'name' => mb_substr((string) ($parsed['deck_name'] ?? 'AI deck'), 0, 255),
            'description' => (string) ($parsed['description'] ?? ''),
            'settings' => ['desired_retention' => 0.9, 'new_per_day' => 20, 'reviews_per_day' => 200, 'maximum_interval' => 36500],
            'source' => 'ai',
            'license' => 'user-owned',
            'redistributable' => false,
        ]);

        $cards = is_array($parsed['cards'] ?? null) ? $parsed['cards'] : [];
        usort($cards, fn (array $a, array $b): int => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));

        foreach ($cards as $position => $card) {
            if (! is_array($card) || trim((string) ($card['front'] ?? '')) === '') {
                continue;
            }

            Flashcard::query()->create([
                'deck_id' => $deck->id,
                'type' => FlashcardType::tryFrom((string) ($card['type'] ?? 'basic')) ?? FlashcardType::Basic,
                'front' => (string) $card['front'],
                'back' => (string) ($card['back'] ?? ''),
                'extra' => (string) ($card['extra'] ?? ''),
                'tags' => is_array($card['tags'] ?? null) ? array_values(array_filter($card['tags'], 'is_string')) : [],
                'language' => in_array($locale, ['es', 'en'], true) ? $locale : 'es',
                'origin' => 'ai_generated',
                'status' => 'active',
                'position' => $position + 1,
            ]);
        }

        return $deck;
    }
}
