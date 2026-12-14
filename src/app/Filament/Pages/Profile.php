<?php

namespace App\Filament\Pages;

use App\Enums\RoleFamily;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Models\ProfileSuggestion;
use App\Services\Ai\AiCredential;
use App\Services\Ai\ProfileParser;
use App\Services\Cv\CvTextExtractor;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * @property Schema $form
 */
class Profile extends Page
{
    protected static ?string $slug = 'profile';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = -20;

    protected string $view = 'filament.pages.profile';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected function currentProfile(): ?CandidateProfile
    {
        $user = Auth::user();

        return app(WorkContext::class)->profile() ?? $user?->profile;
    }

    public function mount(): void
    {
        app(WorkContext::class)->refresh();

        $profile = $this->currentProfile();
        $experiences = (Auth::user()?->profileExperiences() ?? collect())
            ->orderByDesc('start_date')
            ->get()
            ->map(fn (ProfileExperience $experience): array => [
                'id' => $experience->id,
                'company' => $experience->company,
                'role' => $experience->role,
                'start_date' => $experience->start_date?->toDateString(),
                'end_date' => $experience->end_date?->toDateString(),
                'description' => $experience->description,
                'achievements' => $experience->achievements,
                'technologies' => $experience->technologies ?? [],
            ])
            ->all() ?? [];

        $this->form->fill([
            'headline' => $profile?->headline,
            'summary' => $profile?->summary,
            'years_experience' => $profile?->years_experience,
            'current_role' => $profile?->current_role,
            'location' => $profile?->location,
            'work_authorization' => $profile?->work_authorization,
            'weekly_hours_available' => data_get(Auth::user(), 'weekly_hours_available', 10),
            'preferred_study_days' => data_get($profile, 'preferred_study_days', []),
            'links' => data_get($profile, 'links', []),
            'languages' => data_get($profile, 'languages', []),
            'experiences' => $experiences,
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return __('profile.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('profile.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('profile.subheading');
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('parseCv')
                ->label(__('ai.profile.action'))
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->disabled(fn (): bool => ! app(AiCredential::class)->configured(auth()->user())
                    || blank($this->currentProfile()?->cv_text))
                ->tooltip(fn (): string => ! app(AiCredential::class)->configured(auth()->user())
                    ? __('ai.errors.not_configured')
                    : __('ai.profile.action_help'))
                ->action(function (): void {
                    $profile = $this->currentProfile();

                    if ($profile === null || blank($profile->cv_text)) {
                        Notification::make()->title(__('ai.profile.no_cv'))->warning()->send();

                        return;
                    }

                    try {
                        app(ProfileParser::class)->queue(auth()->user(), (string) $profile->cv_text);

                        Notification::make()
                            ->title(__('ai.profile.queued'))
                            ->body(__('ai.profile.queued_body'))
                            ->success()
                            ->actions([
                                Action::make('viewRun')->label(__('ai.profile.view_run'))->url(AiUsage::getUrl()),
                            ])
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title(__('ai.profile.failed'))
                            ->body(mb_substr($exception->getMessage(), 0, 300))
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('suggestions')
                ->label(__('ai.profile.suggestions_action'))
                ->icon('heroicon-o-list-bullet')
                ->color('gray')
                ->url(ProfileSuggestions::getUrl())
                ->badge(fn (): int => ProfileSuggestion::query()
                    ->where('user_id', auth()->id())
                    ->where('status', 'proposed')
                    ->count()),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('profile.navigation');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make(__('profile.steps.basics'))
                        ->description(__('profile.steps.basics_description'))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->schema([
                            TextInput::make('headline')
                                ->label(__('profile.fields.headline'))
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Textarea::make('summary')
                                ->label(__('profile.fields.summary'))
                                ->rows(5)
                                ->helperText(__('profile.helpers.summary'))
                                ->columnSpanFull(),
                            TextInput::make('current_role')
                                ->label(__('profile.fields.current_role'))
                                ->maxLength(255),
                            TextInput::make('years_experience')
                                ->label(__('profile.fields.years_experience'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(60),
                            TextInput::make('location')
                                ->label(__('profile.fields.location'))
                                ->maxLength(255),
                            TextInput::make('work_authorization')
                                ->label(__('profile.fields.work_authorization'))
                                ->helperText(__('profile.helpers.work_authorization'))
                                ->maxLength(255),
                        ])
                        ->columns(2),
                    Step::make(__('profile.steps.experiences'))
                        ->description(__('profile.steps.experiences_description'))
                        ->icon(Heroicon::OutlinedBriefcase)
                        ->schema([
                            Repeater::make('experiences')
                                ->label(__('profile.fields.experiences'))
                                ->schema([
                                    TextInput::make('id')->hidden(),
                                    TextInput::make('company')
                                        ->label(__('profile.fields.company'))
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('role')
                                        ->label(__('profile.fields.role'))
                                        ->required()
                                        ->maxLength(255),
                                    DatePicker::make('start_date')
                                        ->label(__('profile.fields.start_date')),
                                    DatePicker::make('end_date')
                                        ->label(__('profile.fields.end_date')),
                                    Textarea::make('description')
                                        ->label(__('profile.fields.description'))
                                        ->rows(3)
                                        ->columnSpanFull(),
                                    Textarea::make('achievements')
                                        ->label(__('profile.fields.achievements'))
                                        ->helperText(__('profile.helpers.achievements'))
                                        ->rows(3)
                                        ->columnSpanFull(),
                                    TagsInput::make('technologies')
                                        ->label(__('profile.fields.technologies'))
                                        ->columnSpanFull(),
                                ])
                                ->columns(2)
                                ->collapsible()
                                ->addActionLabel(__('profile.actions.add_experience')),
                        ]),
                    Step::make(__('profile.steps.links'))
                        ->description(__('profile.steps.links_description'))
                        ->icon(Heroicon::OutlinedLink)
                        ->schema([
                            Repeater::make('links')
                                ->label(__('profile.fields.links'))
                                ->schema([
                                    TextInput::make('label')
                                        ->label(__('profile.fields.link_label'))
                                        ->required()
                                        ->maxLength(100),
                                    TextInput::make('url')
                                        ->label(__('profile.fields.link_url'))
                                        ->required()
                                        ->url()
                                        ->maxLength(500),
                                ])
                                ->columns(2)
                                ->addActionLabel(__('profile.actions.add_link')),
                            Repeater::make('languages')
                                ->label(__('profile.fields.languages'))
                                ->schema([
                                    TextInput::make('code')
                                        ->label(__('profile.fields.language_code'))
                                        ->required()
                                        ->maxLength(10),
                                    Select::make('level')
                                        ->label(__('profile.fields.language_level'))
                                        ->options([
                                            'basic' => __('profile.language_levels.basic'),
                                            'intermediate' => __('profile.language_levels.intermediate'),
                                            'advanced' => __('profile.language_levels.advanced'),
                                            'fluent' => __('profile.language_levels.fluent'),
                                            'native' => __('profile.language_levels.native'),
                                        ])
                                        ->required(),
                                ])
                                ->columns(2)
                                ->addActionLabel(__('profile.actions.add_language')),
                        ]),
                    Step::make(__('profile.steps.availability'))
                        ->description(__('profile.steps.availability_description'))
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->schema([
                            TextInput::make('weekly_hours_available')
                                ->label(__('profile.fields.weekly_hours'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(80)
                                ->suffix(__('profile.units.hours_per_week'))
                                ->required(),
                            CheckboxList::make('preferred_study_days')
                                ->label(__('profile.fields.study_days'))
                                ->options([
                                    'monday' => __('profile.days.monday'),
                                    'tuesday' => __('profile.days.tuesday'),
                                    'wednesday' => __('profile.days.wednesday'),
                                    'thursday' => __('profile.days.thursday'),
                                    'friday' => __('profile.days.friday'),
                                    'saturday' => __('profile.days.saturday'),
                                    'sunday' => __('profile.days.sunday'),
                                ])
                                ->columns(4)
                                ->columnSpanFull(),
                            FileUpload::make('cv')
                                ->label(__('profile.fields.cv'))
                                ->helperText(__('profile.helpers.cv'))
                                ->disk('local')
                                ->directory('cvs')
                                ->maxSize(10240)
                                ->acceptedFileTypes([
                                    'application/pdf',
                                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                    'text/markdown',
                                    'text/plain',
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(2),
                ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $cvPath = $data['cv'] ?? null;
        $experiences = is_array($data['experiences'] ?? null) ? $data['experiences'] : [];
        $weeklyHours = $data['weekly_hours_available'] ?? null;

        unset($data['cv'], $data['experiences'], $data['weekly_hours_available']);

        $user = Auth::user();

        $profile = DB::transaction(function () use ($data, $experiences, $weeklyHours, $user): CandidateProfile {
            $profile = app(WorkContext::class)->profile()
                ?? $user->profile
                ?? CandidateProfile::query()->create([
                    'user_id' => $user->id,
                    'name' => 'Perfil principal',
                    'role_family' => RoleFamily::Generic,
                    'default_language' => $user->locale ?? 'es',
                    'is_default' => true,
                ]);

            $profile->update($data);
            $user->update(['weekly_hours_available' => $weeklyHours]);

            $keptIds = [];

            foreach ($experiences as $row) {
                if (! is_array($row) || blank($row['company'] ?? null) || blank($row['role'] ?? null)) {
                    continue;
                }

                $attributes = [
                    'company' => (string) $row['company'],
                    'role' => (string) $row['role'],
                    'start_date' => $row['start_date'] ?? null,
                    'end_date' => $row['end_date'] ?? null,
                    'description' => $row['description'] ?? null,
                    'achievements' => $row['achievements'] ?? null,
                    'technologies' => is_array($row['technologies'] ?? null) ? $row['technologies'] : [],
                ];

                $experienceId = is_numeric($row['id'] ?? null)
                    ? $user->profileExperiences()->whereKey((int) $row['id'])->value('id')
                    : null;

                if ($experienceId !== null) {
                    $user->profileExperiences()->whereKey($experienceId)->update($attributes);
                } else {
                    $experienceId = $user->profileExperiences()->create($attributes)->id;
                }

                $keptIds[] = (int) $experienceId;
            }

            foreach ($keptIds as $index => $id) {
                if (! $profile->experiences()->whereKey($id)->exists()) {
                    $profile->experiences()->attach($id, ['order' => $index + 1, 'highlight' => false]);
                }
            }

            return $profile;
        });

        app(WorkContext::class)->setProfile($profile);

        $notification = Notification::make()->title(__('profile.notifications.saved'))->success();

        if (is_array($cvPath)) {
            $cvPath = reset($cvPath);
        }

        if (is_string($cvPath) && $cvPath !== '') {
            $notification = $this->storeCv($profile, $cvPath);
        }

        $notification->send();
        $this->form->fill($this->form->getState());
    }

    protected function storeCv(CandidateProfile $profile, string $path): Notification
    {
        $disk = Storage::disk('local');

        try {
            $text = app(CvTextExtractor::class)->extract($disk->path($path));
        } catch (Throwable $exception) {
            report($exception);

            return Notification::make()
                ->title(__('profile.notifications.cv_error'))
                ->body($exception->getMessage())
                ->warning();
        }

        $version = ((int) $profile->cvs()->max('version')) + 1;

        $profile->cvs()->update(['is_primary' => false]);
        $profile->cvs()->create([
            'filename' => basename($path),
            'path' => $path,
            'mime_type' => $disk->mimeType($path) ?: null,
            'size_bytes' => $disk->size($path),
            'extracted_text' => $text,
            'version' => $version,
            'is_primary' => true,
        ]);

        $profile->update(['cv_text' => $text]);

        return Notification::make()
            ->title(__('profile.notifications.cv_extracted', ['version' => $version]))
            ->success();
    }
}
