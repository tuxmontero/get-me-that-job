<?php

namespace App\Filament\Pages;

use App\Enums\ExamMode;
use App\Models\BankQuestion;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\ExamTopic;
use App\Models\User;
use App\Services\Exams\AdaptiveSelector;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * @property Schema $form
 */
class Exams extends Page
{
    protected static ?string $slug = 'exams';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 21;

    protected string $view = 'filament.pages.exams';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'mode' => ExamMode::Fixed->value,
            'difficulty_min' => 1,
            'difficulty_max' => 4,
            'question_count' => 10,
            'time_limit_minutes' => 20,
            'language' => 'es',
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return __('bank.exam.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('bank.exam.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bank.exam.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('bank.exam.navigation');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('topics')
                    ->label(__('bank.exam.fields.topics'))
                    ->multiple()
                    ->required()
                    ->searchable()
                    ->options(fn (): array => ExamTopic::query()->orderBy('slug')->get()->mapWithKeys(fn (ExamTopic $topic): array => [
                        $topic->id => is_array($topic->name) ? (string) ($topic->name['es'] ?? $topic->name['en'] ?? $topic->slug) : (string) $topic->name,
                    ])->all()),
                Select::make('mode')
                    ->label(__('bank.exam.fields.mode'))
                    ->options(fn (): array => collect(ExamMode::cases())->mapWithKeys(fn (ExamMode $mode): array => [$mode->value => $mode->getLabel()])->all())
                    ->required(),
                TextInput::make('question_count')
                    ->label(__('bank.exam.fields.question_count'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(50)
                    ->required(),
                TextInput::make('difficulty_min')
                    ->label(__('bank.exam.fields.difficulty_min'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(4)
                    ->required(),
                TextInput::make('difficulty_max')
                    ->label(__('bank.exam.fields.difficulty_max'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(4)
                    ->required(),
                TextInput::make('time_limit_minutes')
                    ->label(__('bank.exam.fields.time_limit'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(240),
                Select::make('language')
                    ->label(__('bank.exam.fields.language'))
                    ->options(['es' => __('bank.languages.es'), 'en' => __('bank.languages.en')])
                    ->required(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function startExam(): void
    {
        $data = $this->form->getState();
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $topicIds = array_map('intval', $data['topics'] ?? []);
        $mode = ExamMode::tryFrom((string) $data['mode']) ?? ExamMode::Fixed;
        $count = max(1, (int) $data['question_count']);
        $target = app(WorkContext::class)->target();

        $session = ExamSession::query()->create([
            'user_id' => $user->id,
            'target_id' => $target?->id,
            'mode' => $mode,
            'topics' => $topicIds,
            'difficulty_min' => (int) $data['difficulty_min'],
            'difficulty_max' => (int) $data['difficulty_max'],
            'language' => (string) $data['language'],
            'question_count' => $count,
            'time_limit_minutes' => filled($data['time_limit_minutes'] ?? null) ? (int) $data['time_limit_minutes'] : null,
            'started_at' => now(),
        ]);

        if ($mode === ExamMode::Adaptive) {
            $question = app(AdaptiveSelector::class)->selectQuestion(2, [], $topicIds);

            if ($question !== null) {
                $this->createAnswer($session, $question, 2);
            }
        } else {
            $questions = BankQuestion::query()
                ->where('status', 'active')
                ->whereBetween('difficulty', [(int) $data['difficulty_min'], (int) $data['difficulty_max']])
                ->when($topicIds !== [], fn ($query) => $query->whereHas('topics', fn ($q) => $q->whereIn('exam_topics.id', $topicIds)))
                ->inRandomOrder()
                ->limit($count)
                ->get();

            foreach ($questions as $question) {
                $this->createAnswer($session, $question, (int) $question->difficulty->value);
            }
        }

        if ($session->answers()->count() === 0) {
            $session->delete();

            Notification::make()
                ->title(__('bank.exam.no_questions'))
                ->danger()
                ->send();

            return;
        }

        $this->redirect(TakeExam::getUrl(['session' => $session->id]));
    }

    protected function createAnswer(ExamSession $session, BankQuestion $question, int $difficulty): ExamAnswer
    {
        return ExamAnswer::query()->firstOrCreate(
            ['exam_session_id' => $session->id, 'bank_question_id' => $question->id],
            ['difficulty_at_time' => $difficulty],
        );
    }

    /** @return Collection<int, ExamSession> */
    public function sessions(): Collection
    {
        return ExamSession::query()
            ->where('user_id', Auth::id())
            ->latest('id')
            ->limit(10)
            ->get();
    }
}
