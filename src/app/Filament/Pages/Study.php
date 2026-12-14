<?php

namespace App\Filament\Pages;

use App\Enums\ReviewRating;
use App\Models\BankQuestion;
use App\Models\Deck;
use App\Models\Flashcard;
use App\Models\ReviewCard;
use App\Models\StudySession;
use App\Models\User;
use App\Services\Exams\CardReviewService;
use App\Services\Exams\FlashcardGrader;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class Study extends Page
{
    protected static ?string $slug = 'study';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 22;

    protected string $view = 'filament.pages.study';

    public ?int $cardId = null;

    public ?int $questionId = null;

    public ?int $flashcardId = null;

    public string $reviewableType = '';

    public string $typedAnswer = '';

    public ?string $typedFeedback = null;

    public bool $showAnswer = false;

    public ?string $lastInterval = null;

    public int $reviewed = 0;

    public int $correct = 0;

    public int $startedAt = 0;

    public ?int $sessionId = null;

    public ?int $lastLogId = null;

    public ?int $lastReviewedCardId = null;

    public ?int $deckFilter = null;

    public ?string $summary = null;

    public function mount(): void
    {
        $this->ensureSession();

        $deck = request()->query('deck');

        if (is_numeric($deck)) {
            $this->startDeck((int) $deck);

            return;
        }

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

    public function currentFlashcard(): ?Flashcard
    {
        return $this->flashcardId !== null ? Flashcard::query()->with('deck')->find($this->flashcardId) : null;
    }

    public function currentCard(): ?ReviewCard
    {
        return $this->cardId !== null ? ReviewCard::query()->find($this->cardId) : null;
    }

    public function checkTyped(FlashcardGrader $grader): void
    {
        $card = $this->currentFlashcard();

        if ($card === null) {
            return;
        }

        $this->typedFeedback = $grader->grade((string) $card->back, $this->typedAnswer)
            ? __('cards.study.typed_correct')
            : __('cards.study.typed_wrong');
        $this->showAnswer = true;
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

        $log = app(CardReviewService::class)->review($card, $ratingEnum, durationMs: $duration, sessionId: $this->sessionId);

        $this->lastLogId = $log->logs()->latest('id')->value('id');
        $this->lastReviewedCardId = $card->id;
        $this->lastInterval = $log->due_at !== null ? $log->due_at->diffForHumans() : null;
        $this->reviewed++;

        if ($ratingEnum !== ReviewRating::Again) {
            $this->correct++;
        }

        $this->touchSession(false);
        $this->showAnswer = false;
        $this->typedAnswer = '';
        $this->typedFeedback = null;
        $this->loadNext();

        if ($this->cardId === null) {
            $this->finishSession();
            Notification::make()->title(__('bank.study.finished'))->success()->send();
        }
    }

    public function undoLast(): void
    {
        if ($this->lastLogId === null) {
            return;
        }

        $card = $this->lastReviewedCardId !== null
            ? ReviewCard::query()->find($this->lastReviewedCardId)
            : $this->currentCard();

        if ($card === null || ! app(CardReviewService::class)->undo($card)) {
            return;
        }

        $reviewable = $card->reviewable;
        $this->cardId = $card->id;
        $this->reviewableType = $card->reviewable_type;
        $this->questionId = $reviewable instanceof BankQuestion ? $reviewable->id : null;
        $this->flashcardId = $reviewable instanceof Flashcard ? $reviewable->id : null;
        $this->lastLogId = null;
        $this->lastReviewedCardId = null;
        $this->reviewed = max(0, $this->reviewed - 1);
        $this->correct = max(0, $this->correct - 1);
        $this->showAnswer = true;
        $this->lastInterval = $card->due_at?->diffForHumans();
        $this->touchSession(false);
        Notification::make()->title(__('cards.study.undone'))->success()->send();
    }

    public function loadNext(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $due = app(CardReviewService::class)->dueCards($user, deckId: $this->deckFilter)->first();

        if ($due === null) {
            $this->cardId = null;
            $this->questionId = null;
            $this->flashcardId = null;

            return;
        }

        $reviewable = $due->reviewable;

        if (! $reviewable instanceof BankQuestion && ! $reviewable instanceof Flashcard) {
            $this->cardId = null;
            $this->questionId = null;
            $this->flashcardId = null;

            return;
        }

        $this->cardId = $due->id;
        $this->reviewableType = $due->reviewable_type;
        $this->questionId = $reviewable instanceof BankQuestion ? $reviewable->id : null;
        $this->flashcardId = $reviewable instanceof Flashcard ? $reviewable->id : null;
        $this->typedAnswer = '';
        $this->typedFeedback = null;
        $this->startedAt = (int) microtime(true);
    }

    public function startPractice(): void
    {
        $this->deckFilter = null;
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
        $this->deckFilter = null;
        $this->cardId = $card->id;
        $this->reviewableType = BankQuestion::class;
        $this->questionId = $question->id;
        $this->flashcardId = null;
        $this->startedAt = (int) microtime(true);
    }

    public function startDeck(int $deckId): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $deck = Deck::query()->where('user_id', $user->id)->find($deckId);

        if ($deck === null) {
            return;
        }

        foreach ($deck->cards()->where('status', 'active')->get() as $card) {
            app(CardReviewService::class)->cardFor($user, $card);
        }

        $this->deckFilter = $deck->id;

        if ($this->sessionId !== null) {
            StudySession::query()->whereKey($this->sessionId)->update(['decks' => [$deck->id]]);
        }

        $this->loadNext();
    }

    protected function ensureSession(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $this->sessionId = StudySession::query()->create([
            'user_id' => $user->id,
            'decks' => $this->deckFilter !== null ? [$this->deckFilter] : [],
            'started_at' => now(),
            'cards_seen' => 0,
            'correct_count' => 0,
            'duration_seconds' => 0,
        ])->id;
    }

    protected function touchSession(bool $finish): void
    {
        if ($this->sessionId === null) {
            return;
        }

        $session = StudySession::query()->find($this->sessionId);

        if ($session === null) {
            return;
        }

        $session->update([
            'cards_seen' => $this->reviewed,
            'correct_count' => $this->correct,
            'duration_seconds' => $session->started_at !== null ? max(0, (int) $session->started_at->diffInSeconds(now())) : 0,
            'finished_at' => $finish ? now() : null,
        ]);
    }

    protected function finishSession(): void
    {
        $this->touchSession(true);
        $this->summary = __('cards.study.summary', [
            'seen' => $this->reviewed,
            'correct' => $this->correct,
            'minutes' => $this->sessionId !== null
                ? max(0, (int) (StudySession::query()->find($this->sessionId)?->started_at?->diffInMinutes(now()) ?? 0))
                : 0,
        ]);
        $this->sessionId = null;
    }

    /** @return Collection<int, Deck> */
    public function decks(): Collection
    {
        $user = Auth::user();

        return $user instanceof User
            ? $user->decks()->withCount('cards')->orderBy('name')->get()
            : Deck::query()->whereRaw('1 = 0')->get();
    }
}
