<?php

namespace App\Filament\Pages;

use App\Models\AiSetting;
use App\Services\Ai\AiCredential;
use App\Services\Ai\LlmGateway;
use App\Services\Ai\ModelCatalog;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * @property Schema $form
 */
class AiSettings extends Page
{
    protected static ?string $slug = 'settings/ai';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected string $view = 'filament.pages.ai-settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $setting = AiSetting::query()->where('user_id', Auth::id())->first();

        $this->form->fill([
            'model_investigation' => data_get($setting, 'model_investigation', 'openrouter/auto'),
            'model_planning' => data_get($setting, 'model_planning', 'openrouter/auto'),
            'model_fast' => data_get($setting, 'model_fast', 'openrouter/auto'),
            'web_search_enabled' => data_get($setting, 'web_search_enabled', true),
            'web_search_max_results' => data_get($setting, 'web_search_max_results', 5),
            'web_search_max_uses' => data_get($setting, 'web_search_max_uses', 2),
            'web_search_engine' => data_get($setting, 'web_search_engine', 'auto'),
            'web_search_include_domains' => data_get($setting, 'web_search_include_domains', []),
            'web_search_exclude_domains' => data_get($setting, 'web_search_exclude_domains', []),
            'provider_privacy_only' => data_get($setting, 'provider_privacy_only', true),
            'provider_zdr' => data_get($setting, 'provider_zdr', false),
            'monthly_budget_usd' => data_get($setting, 'monthly_budget_usd'),
            'output_locale' => data_get($setting, 'output_locale', 'es'),
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return __('ai.settings.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('ai.settings.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('ai.settings.subheading');
    }

    public function hasApiKey(): bool
    {
        return app(AiCredential::class)->configured(Auth::user());
    }

    /** @return array<string, string> */
    public function modelOptions(): array
    {
        try {
            $options = app(ModelCatalog::class)->options(
                app(AiCredential::class)->keyFor(Auth::user()),
            );

            return $options === [] ? ['openrouter/auto' => 'openrouter/auto'] : $options;
        } catch (Throwable $exception) {
            report($exception);

            return ['openrouter/auto' => 'openrouter/auto'];
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('ai.settings.sections.api_key'))
                    ->description(__('ai.settings.sections.api_key_description'))
                    ->schema([
                        TextInput::make('api_key')
                            ->label(__('ai.settings.fields.api_key'))
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->helperText(__('ai.settings.helpers.api_key'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ai.settings.sections.models'))
                    ->description(__('ai.settings.sections.models_description'))
                    ->schema([
                        Select::make('model_investigation')
                            ->label(__('ai.settings.fields.model_investigation'))
                            ->options(fn (): array => $this->modelOptions())
                            ->searchable()
                            ->required(),
                        Select::make('model_planning')
                            ->label(__('ai.settings.fields.model_planning'))
                            ->options(fn (): array => $this->modelOptions())
                            ->searchable()
                            ->required(),
                        Select::make('model_fast')
                            ->label(__('ai.settings.fields.model_fast'))
                            ->options(fn (): array => $this->modelOptions())
                            ->searchable()
                            ->required(),
                        Select::make('output_locale')
                            ->label(__('ai.settings.fields.output_locale'))
                            ->options(['es' => __('ai.locales.es'), 'en' => __('ai.locales.en')])
                            ->required(),
                    ])
                    ->columns(2),
                Section::make(__('ai.settings.sections.web_search'))
                    ->description(__('ai.settings.sections.web_search_description'))
                    ->schema([
                        Toggle::make('web_search_enabled')
                            ->label(__('ai.settings.fields.web_search_enabled')),
                        Select::make('web_search_engine')
                            ->label(__('ai.settings.fields.web_search_engine'))
                            ->options([
                                'auto' => 'auto',
                                'native' => 'native',
                                'exa' => 'exa',
                                'firecrawl' => 'firecrawl',
                                'parallel' => 'parallel',
                                'perplexity' => 'perplexity',
                            ]),
                        TextInput::make('web_search_max_results')
                            ->label(__('ai.settings.fields.web_search_max_results'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(25)
                            ->default(5),
                        TextInput::make('web_search_max_uses')
                            ->label(__('ai.settings.fields.web_search_max_uses'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(10)
                            ->default(2),
                        TagsInput::make('web_search_include_domains')
                            ->label(__('ai.settings.fields.include_domains'))
                            ->placeholder('example.com')
                            ->columnSpanFull(),
                        TagsInput::make('web_search_exclude_domains')
                            ->label(__('ai.settings.fields.exclude_domains'))
                            ->placeholder('reddit.com')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make(__('ai.settings.sections.privacy'))
                    ->description(__('ai.settings.sections.privacy_description'))
                    ->schema([
                        Toggle::make('provider_privacy_only')
                            ->label(__('ai.settings.fields.provider_privacy_only')),
                        Toggle::make('provider_zdr')
                            ->label(__('ai.settings.fields.provider_zdr')),
                    ])
                    ->columns(2),
                Section::make(__('ai.settings.sections.budget'))
                    ->description(__('ai.settings.sections.budget_description'))
                    ->schema([
                        TextInput::make('monthly_budget_usd')
                            ->label(__('ai.settings.fields.monthly_budget'))
                            ->numeric()
                            ->minValue(0)
                            ->prefix('$')
                            ->helperText(__('ai.settings.helpers.monthly_budget')),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $apiKey = trim((string) ($data['api_key'] ?? ''));
        unset($data['api_key']);

        $setting = AiSetting::query()->updateOrCreate(
            ['user_id' => Auth::id()],
            $data,
        );

        if ($apiKey !== '') {
            $setting->update(['api_key' => $apiKey]);
        }

        $this->data['api_key'] = '';

        Notification::make()->title(__('ai.settings.notifications.saved'))->success()->send();
    }

    public function testConnection(): void
    {
        $formKey = trim((string) ($this->data['api_key'] ?? ''));
        $key = $formKey !== '' ? $formKey : app(AiCredential::class)->keyFor(Auth::user());

        if ($key === null) {
            Notification::make()->title(__('ai.errors.not_configured'))->danger()->send();

            return;
        }

        try {
            $info = app(LlmGateway::class)->keyInfo($key);

            AiSetting::query()->updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'last_tested_at' => now(),
                    'last_test_status' => 'success',
                ],
            );

            Notification::make()
                ->title(__('ai.settings.notifications.connection_ok'))
                ->body(__('ai.settings.notifications.balance', [
                    'remaining' => $info['limit_remaining'] ?? '—',
                    'usage' => $info['usage'] ?? '—',
                ]))
                ->success()
                ->send();
        } catch (Throwable $exception) {
            AiSetting::query()->updateOrCreate(
                ['user_id' => Auth::id()],
                [
                    'last_tested_at' => now(),
                    'last_test_status' => 'failed',
                ],
            );

            Notification::make()
                ->title(__('ai.settings.notifications.connection_failed'))
                ->body(mb_substr($exception->getMessage(), 0, 300))
                ->danger()
                ->send();
        }
    }
}
