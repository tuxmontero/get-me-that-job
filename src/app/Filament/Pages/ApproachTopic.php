<?php

namespace App\Filament\Pages;

use App\Enums\FlashcardType;
use App\Jobs\BuildTopicDeckJob;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\User;
use App\Services\Ai\AiCredential;
use App\Services\Exams\CardReviewService;
use App\Services\Exams\SeedGlossary;
use App\Services\Exams\TopicMapper;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ApproachTopic extends Page
{
    protected static ?string $slug = 'approach-topic';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 21;

    protected string $view = 'filament.pages.approach-topic';

    public string $topic = '';

    public string $level = 'from_scratch';

    public string $seedKey = 'linux';

    public function getTitle(): string|Htmlable
    {
        return __('cards.approach.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('cards.approach.heading');
    }

    public static function getNavigationLabel(): string
    {
        return __('cards.approach.navigation');
    }

    /** @return array<string, string> */
    public function seedOptions(): array
    {
        $options = [];

        foreach (app(SeedGlossary::class)->all() as $key => $glossary) {
            $options[$key] = (string) ($glossary['name'] ?? $key);
        }

        return $options;
    }

    public function aiAvailable(): bool
    {
        $user = Auth::user();

        return $user instanceof User && app(AiCredential::class)->configured($user);
    }

    public function createFromSeed(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $glossary = app(SeedGlossary::class)->all()[$this->seedKey] ?? null;

        if ($glossary === null) {
            return;
        }

        $deck = Deck::query()->firstOrCreate(
            ['user_id' => $user->id, 'name' => 'Aproximarme: '.$glossary['name']],
            [
                'description' => (string) ($glossary['description'] ?? ''),
                'settings' => ['desired_retention' => 0.9, 'new_per_day' => 20, 'reviews_per_day' => 200, 'maximum_interval' => 36500],
                'source' => 'seed',
                'license' => 'CC BY 4.0',
                'redistributable' => true,
            ],
        );

        foreach (array_values($glossary['cards']) as $position => $card) {
            [$front, $back, $extra] = $card;

            $flashcard = Flashcard::query()->firstOrCreate(
                ['deck_id' => $deck->id, 'front' => (string) $front, 'cloze_key' => null],
                [
                    'type' => FlashcardType::Term,
                    'back' => (string) $back,
                    'extra' => (string) $extra,
                    'tags' => [Str::slug($this->seedKey)],
                    'language' => 'en',
                    'origin' => 'seed',
                    'status' => 'active',
                    'position' => $position + 1,
                ],
            );

            app(CardReviewService::class)->cardFor($user, $flashcard);
        }

        Notification::make()->title(__('cards.approach.created', ['count' => count($glossary['cards'])]))->success()->send();
        $this->redirect(Study::getUrl().'?deck='.$deck->id);
    }

    public function generate(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        if (trim($this->topic) === '') {
            Notification::make()->title(__('cards.approach.topic_required'))->warning()->send();

            return;
        }

        $run = app(TopicMapper::class)->queue($user, trim($this->topic), $this->level, app()->getLocale());

        if ($run === null) {
            Notification::make()->title(__('cards.approach.no_ai'))->warning()->send();

            return;
        }

        BuildTopicDeckJob::dispatch($run->id, $user->id, app()->getLocale())->onQueue('ai');
        Notification::make()->title(__('cards.approach.queued'))->success()->send();
    }

    /** @return array<int, Deck> */
    public function recentDecks(): array
    {
        $user = Auth::user();

        return $user instanceof User
            ? Deck::query()->where('user_id', $user->id)->latest('id')->limit(5)->get()->all()
            : [];
    }
}
