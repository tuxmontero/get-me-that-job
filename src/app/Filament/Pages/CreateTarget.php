<?php

namespace App\Filament\Pages;

use App\Enums\RoleFamily;
use App\Enums\Seniority;
use App\Enums\TargetStatus;
use App\Enums\WorkMode;
use App\Models\CandidateProfile;
use App\Models\Target;
use App\Services\Templates\TemplateRepository;
use App\Support\BilingualText;
use App\Support\WorkContext;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * @property Schema $form
 */
class CreateTarget extends Page
{
    protected static ?string $slug = 'targets/create';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.create-target';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    protected function currentProfile(): ?CandidateProfile
    {
        $user = auth()->user();

        return $user?->profile;
    }

    public function mount(): void
    {
        $profile = $this->currentProfile();
        $activeProfile = app(WorkContext::class)->profile();

        $this->form->fill([
            'candidate_profile_id' => data_get($activeProfile, 'id') ?? data_get($profile, 'id'),
            'role_family' => RoleFamily::Sre->value,
            'seniority' => Seniority::Senior->value,
            'work_mode' => WorkMode::Hybrid->value,
            'process_language' => 'en',
            'priority' => 3,
            'weekly_hours' => data_get($profile, 'weekly_hours_available', 10),
            'target_ready_date' => now()->addWeeks(6)->toDateString(),
            'template_key' => 'sre-devops-platform',
            'research_requested' => true,
            'focus' => true,
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return __('targets.create.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('targets.create.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('targets.create.subheading');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make(__('targets.create.steps.company'))
                        ->description(__('targets.create.steps.company_description'))
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->schema([
                            Select::make('candidate_profile_id')
                                ->label(__('targets.fields.candidate_profile'))
                                ->options(fn (): array => auth()->user()->profiles()->active()->pluck('name', 'id')->all())
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('company_name')
                                ->label(__('targets.fields.company_name'))
                                ->required()
                                ->maxLength(255),
                            TextInput::make('company_website')
                                ->label(__('targets.fields.company_website'))
                                ->url()
                                ->maxLength(255),
                            TextInput::make('role_title')
                                ->label(__('targets.fields.role_title'))
                                ->required()
                                ->maxLength(255),
                            Select::make('role_family')
                                ->label(__('targets.fields.role_family'))
                                ->options(RoleFamily::class)
                                ->required(),
                            Select::make('seniority')
                                ->label(__('targets.fields.seniority'))
                                ->options(Seniority::class),
                            TextInput::make('location')
                                ->label(__('targets.fields.location'))
                                ->maxLength(255),
                            Select::make('work_mode')
                                ->label(__('targets.fields.work_mode'))
                                ->options(WorkMode::class)
                                ->required(),
                            Select::make('priority')
                                ->label(__('targets.fields.priority'))
                                ->options([
                                    1 => __('targets.priority.1'),
                                    2 => __('targets.priority.2'),
                                    3 => __('targets.priority.3'),
                                    4 => __('targets.priority.4'),
                                    5 => __('targets.priority.5'),
                                ])
                                ->default(3),
                        ])
                        ->columns(2),
                    Step::make(__('targets.create.steps.posting'))
                        ->description(__('targets.create.steps.posting_description'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->schema([
                            MarkdownEditor::make('job_description')
                                ->label(__('targets.fields.job_description'))
                                ->helperText(__('targets.helpers.job_description'))
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('job_posting_url')
                                ->label(__('targets.fields.job_posting_url'))
                                ->url()
                                ->maxLength(1000)
                                ->columnSpanFull(),
                        ]),
                    Step::make(__('targets.create.steps.dates'))
                        ->description(__('targets.create.steps.dates_description'))
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->schema([
                            DatePicker::make('application_deadline')
                                ->label(__('targets.fields.application_deadline'))
                                ->helperText(__('targets.helpers.application_deadline')),
                            DatePicker::make('target_ready_date')
                                ->label(__('targets.fields.target_ready_date'))
                                ->required(),
                            TextInput::make('weekly_hours_allocation')
                                ->label(__('targets.fields.weekly_hours_allocation'))
                                ->helperText(__('targets.helpers.weekly_hours_allocation'))
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(80)
                                ->suffix(__('profile.units.hours_per_week'))
                                ->required(),
                        ])
                        ->columns(2),
                    Step::make(__('targets.create.steps.process'))
                        ->description(__('targets.create.steps.process_description'))
                        ->icon(Heroicon::OutlinedLanguage)
                        ->schema([
                            Select::make('process_language')
                                ->label(__('targets.fields.process_language'))
                                ->options([
                                    'es' => __('targets.languages.es'),
                                    'en' => __('targets.languages.en'),
                                ])
                                ->required(),
                            TextInput::make('salary_range')
                                ->label(__('targets.fields.salary_range'))
                                ->maxLength(255),
                            TextInput::make('source')
                                ->label(__('targets.fields.source'))
                                ->maxLength(255),
                            TextInput::make('referral_contact')
                                ->label(__('targets.fields.referral_contact'))
                                ->maxLength(255),
                        ])
                        ->columns(2),
                    Step::make(__('targets.create.steps.context'))
                        ->description(__('targets.create.steps.context_description'))
                        ->icon(Heroicon::OutlinedLightBulb)
                        ->schema([
                            Textarea::make('known_company_notes')
                                ->label(__('targets.fields.known_company_notes'))
                                ->helperText(__('targets.helpers.known_company_notes'))
                                ->rows(6)
                                ->columnSpanFull(),
                        ]),
                    Step::make(__('targets.create.steps.template'))
                        ->description(__('targets.create.steps.template_description'))
                        ->icon(Heroicon::OutlinedRectangleStack)
                        ->schema([
                            Select::make('template_key')
                                ->label(__('targets.fields.template_key'))
                                ->options(fn (): array => app(TemplateRepository::class)
                                    ->all()
                                    ->mapWithKeys(fn (array $definition, string $slug): array => [
                                        $slug => BilingualText::get($definition['name'] ?? $slug),
                                    ])
                                    ->all())
                                ->required(),
                            Toggle::make('research_requested')
                                ->label(__('targets.fields.research_requested'))
                                ->helperText(__('targets.helpers.research_requested'))
                                ->default(true),
                            Toggle::make('focus')
                                ->label(__('targets.fields.focus'))
                                ->helperText(__('targets.helpers.focus'))
                                ->default(true),
                        ]),
                ]),
            ])
            ->statePath('data');
    }

    public function create(): void
    {
        $data = $this->form->getState();
        $focus = (bool) ($data['focus'] ?? true);
        unset($data['focus']);

        $profile = CandidateProfile::query()
            ->where('user_id', auth()->id())
            ->find($data['candidate_profile_id']);

        abort_if($profile === null, 403);

        $data['weekly_hours'] = $data['weekly_hours_allocation'] ?? null;

        $target = Target::query()->create([
            ...$data,
            'user_id' => auth()->id(),
            'candidate_profile_id' => $profile->id,
            'status' => TargetStatus::Researching,
        ]);

        $context = app(WorkContext::class);
        $context->setProfile($profile);

        if ($focus) {
            $context->setTarget($target);
        }

        Notification::make()
            ->title(__('targets.create.notifications.created'))
            ->success()
            ->send();

        $this->redirect(ViewTarget::getUrl(['target' => $target->id]));
    }
}
