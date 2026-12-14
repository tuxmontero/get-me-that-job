<?php

namespace App\Filament\Pages;

use App\Enums\ReviewRating;
use App\Models\BankQuestion;
use App\Models\ReviewCard;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class Study extends Page
{
    protected static ?string $slug = 'study';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 22;

    protected string $view = 'filament.pages.study';

    public ?int $cardId = null;

    public ?int $questionId = null;

    public bool $showAnswer = false;

    public ?string $lastInterval = null;

    public int $reviewed = 0;

    public int $startedAt = 0;

    public function mount(): void
    {
        $question = request()->query('question');

        if (is_numeric($question)) {
            $bankQuestion = BankQuestion::query()->where('status', 'active')->find((int) $question);

            if ($bankQuestion !== null) {
                $this->loadQuestion($bankQuestion);

                return;
            }
        }

        $this->loadNext();
    }

    public function getTitle(): string|Htmlable
    {
        return __('bank.study.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('bank.study.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bank.study.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('bank.study.navigation');
    }

    public function currentQuestion(): ?BankQuestion
    {
        return $this->questionId !== null ? BankQuestion::query()->with('topics')->find($this->questionId) : null;
    }

    public function currentCard(): ?ReviewCard
    {
        return $this->cardId !== null ? ReviewCard::query()->find($this->cardId) : null;
    }

    public function reveal(): void
    {
        $this->showAnswer = true;
    }

    public function rate(string $rating): void
    {
        $card = $this->currentCard();

        if ($card === null) {
            return;
        }

        $ratingEnum = ReviewRating::tryFrom($rating);

        if ($ratingEnum === null) {
            return;
        }

        $duration = $this->startedAt > 0 ? (int) ((microtime(true) - $this->startedAt) * 1000) : 0;

        $updated = app(CardReviewService::class)->review($card, $ratingEnum, durationMs: $duration);

        $this->lastInterval = $updated->due_at !== null ? $updated->due_at->diffForHumans() : null;
        $this->reviewed++;
        $this->showAnswer = false;
        $this->loadNext();

        if ($this->cardId === null) {
            Notification::make()->title(__('bank.study.finished'))->success()->send();
        }
    }

    public function loadNext(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $due = app(CardReviewService::class)->dueCards($user)->first();

        if ($due === null) {
            $this->cardId = null;
            $this->questionId = null;

            return;
        }

        $question = $due->reviewable;

        if (! $question instanceof BankQuestion) {
            $this->cardId = null;
            $this->questionId = null;

            return;
        }

        $this->cardId = $due->id;
        $this->questionId = $question->id;
        $this->startedAt = (int) microtime(true);
    }

    public function startPractice(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $questions = BankQuestion::query()
            ->where('status', 'active')
            ->whereDoesntHave('reviewCards', fn ($query) => $query->where('user_id', $user->id))
            ->inRandomOrder()
            ->limit(10)
            ->get();

        foreach ($questions as $question) {
            app(CardReviewService::class)->cardFor($user, $question);
        }

        $this->loadNext();
    }

    public function getDueCount(): int
    {
        $user = Auth::user();

        return $user instanceof User
            ? ReviewCard::query()->where('user_id', $user->id)->where('due_at', '<=', now())->count()
            : 0;
    }

    protected function loadQuestion(BankQuestion $question): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $card = app(CardReviewService::class)->cardFor($user, $question);
        $this->cardId = $card->id;
        $this->questionId = $question->id;
        $this->startedAt = (int) microtime(true);
    }
}
