<?php

use App\Filament\Pages\ApproachTopic;
use App\Models\AiSetting;
use App\Models\Deck;
use App\Models\ReviewCard;
use App\Models\User;
use App\Services\Ai\AiRunner;
use App\Services\Ai\LlmGateway;
use App\Services\Ai\LlmResponse;
use App\Services\Exams\TopicMapper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Support\FakeLlmGateway;

uses(RefreshDatabase::class);

it('creates a seed deck ordered by dependency', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ApproachTopic::class)
        ->set('seedKey', 'gitops')
        ->call('createFromSeed');

    $deck = Deck::query()->where('user_id', $user->id)->firstOrFail();

    expect($deck->name)->toBe('Aproximarme: GitOps')
        ->and($deck->cards()->count())->toBeGreaterThanOrEqual(15)
        ->and($deck->cards()->orderBy('position')->first()?->position)->toBe(1)
        ->and(ReviewCard::query()->where('user_id', $user->id)->count())->toBe($deck->cards()->count());
});

it('builds a dependency-ordered deck from an AI topic map', function (): void {
    Cache::flush();
    $user = User::factory()->create();
    AiSetting::query()->create(['user_id' => $user->id, 'api_key' => 'sk-test', 'model_fast' => 'openrouter/auto']);

    $cards = [];
    for ($index = 1; $index <= 10; $index++) {
        $cards[] = [
            'front' => "Concept {$index}",
            'back' => "Definition {$index}",
            'extra' => "Interview relevance {$index}",
            'type' => $index <= 4 ? 'term' : 'basic',
            'tags' => ['gitops'],
            'order' => 11 - $index,
        ];
    }

    $fake = new FakeLlmGateway;
    $fake->chatResponses[] = new LlmResponse(json_encode([
        'deck_name' => 'GitOps map',
        'description' => 'Ordered GitOps concepts',
        'cards' => $cards,
    ], JSON_THROW_ON_ERROR), 'openrouter/auto', 100, 80, 0.02, []);
    app()->instance(LlmGateway::class, $fake);

    $mapper = app(TopicMapper::class);
    $run = $mapper->queue($user, 'GitOps', 'from_scratch', 'en');

    expect($run)->not->toBeNull();

    $run = app(AiRunner::class)->execute($run);
    $deck = $mapper->apply($run, $user, 'en');

    expect($deck->name)->toBe('GitOps map')
        ->and($deck->cards()->count())->toBe(10)
        ->and($deck->cards()->orderBy('position')->first()?->front)->toBe('Concept 10')
        ->and($deck->cards()->first()?->language)->toBe('en');
});

it('falls back with a warning when AI is not configured', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test(ApproachTopic::class)
        ->set('topic', 'GitOps')
        ->call('generate')
        ->assertNotified();

    expect(Deck::query()->count())->toBe(0);
});
