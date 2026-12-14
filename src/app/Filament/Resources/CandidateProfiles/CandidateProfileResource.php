<?php

namespace App\Filament\Resources\CandidateProfiles;

use App\Enums\RoleFamily;
use App\Filament\Resources\CandidateProfiles\Pages\CreateCandidateProfile;
use App\Filament\Resources\CandidateProfiles\Pages\EditCandidateProfile;
use App\Filament\Resources\CandidateProfiles\Pages\ListCandidateProfiles;
use App\Models\CandidateProfile;
use App\Models\ProfileExperience;
use App\Services\Profile\CandidateProfileDuplicator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CandidateProfileResource extends Resource
{
    protected static ?string $model = CandidateProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = -21;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Wizard::make([
                    Step::make(__('candidate_profiles.steps.role'))
                        ->description(__('candidate_profiles.steps.role_description'))
                        ->schema([
                            TextInput::make('name')
                                ->label(__('candidate_profiles.fields.name'))
                                ->placeholder(__('candidate_profiles.placeholders.name'))
                                ->required()
                                ->maxLength(255),
                            Select::make('role_family')
                                ->label(__('candidate_profiles.fields.role_family'))
                                ->options(RoleFamily::class)
                                ->required(),
                            Select::make('default_language')
                                ->label(__('candidate_profiles.fields.default_language'))
                                ->options(['es' => __('candidate_profiles.languages.es'), 'en' => __('candidate_profiles.languages.en')])
                                ->default('es')
                                ->required(),
                            Toggle::make('is_default')
                                ->label(__('candidate_profiles.fields.is_default'))
                                ->helperText(__('candidate_profiles.helpers.is_default')),
                            TextInput::make('color')
                                ->label(__('candidate_profiles.fields.color'))
                                ->placeholder('#0f766e')
                                ->maxLength(20),
                            TextInput::make('icon')
                                ->label(__('candidate_profiles.fields.icon'))
                                ->placeholder('heroicon-o-server')
                                ->maxLength(100),
                        ])
                        ->columns(2),
                    Step::make(__('candidate_profiles.steps.presentation'))
                        ->description(__('candidate_profiles.steps.presentation_description'))
                        ->schema([
                            TextInput::make('headline')
                                ->label(__('candidate_profiles.fields.headline'))
                                ->maxLength(255)
                                ->columnSpanFull(),
                            Textarea::make('summary')
                                ->label(__('candidate_profiles.fields.summary'))
                                ->rows(5)
                                ->columnSpanFull(),
                        ]),
                    Step::make(__('candidate_profiles.steps.highlights'))
                        ->description(__('candidate_profiles.steps.highlights_description'))
                        ->schema([
                            Select::make('experience_ids')
                                ->label(__('candidate_profiles.fields.experiences'))
                                ->multiple()
                                ->options(fn (): array => auth()->user()?->profileExperiences()
                                    ->orderByDesc('start_date')
                                    ->get()
                                    ->mapWithKeys(fn (ProfileExperience $experience): array => [
                                        $experience->id => $experience->role.' · '.$experience->company,
                                    ])->all() ?? [])
                                ->columnSpanFull(),
                            Select::make('story_ids')
                                ->label(__('candidate_profiles.fields.stories'))
                                ->multiple()
                                ->options(fn (): array => auth()->user()?->stories()->pluck('title', 'id')->all() ?? [])
                                ->columnSpanFull(),
                            Select::make('portfolio_project_ids')
                                ->label(__('candidate_profiles.fields.projects'))
                                ->multiple()
                                ->options(fn (): array => auth()->user()?->portfolioProjects()->pluck('title', 'id')->all() ?? [])
                                ->columnSpanFull(),
                        ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('candidate_profiles.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('role_family')
                    ->label(__('candidate_profiles.fields.role_family'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof RoleFamily ? $state->getLabel() : (string) $state),
                TextColumn::make('headline')
                    ->label(__('candidate_profiles.fields.headline'))
                    ->limit(50),
                TextColumn::make('targets_count')
                    ->counts('targets')
                    ->label(__('candidate_profiles.fields.targets')),
                TextColumn::make('is_default')
                    ->label(__('candidate_profiles.fields.is_default'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state ? __('candidate_profiles.default_yes') : __('candidate_profiles.default_no'))
                    ->color(fn (mixed $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('archived_at')
                    ->label(__('candidate_profiles.fields.archived'))
                    ->dateTime()
                    ->toggleable(),
            ])
            ->actions([
                EditAction::make(),
                Action::make('duplicate')
                    ->label(__('candidate_profiles.actions.duplicate'))
                    ->icon('heroicon-o-document-duplicate')
                    ->requiresConfirmation()
                    ->action(function (CandidateProfile $record): void {
                        $copy = app(CandidateProfileDuplicator::class)->duplicate($record);
                        Notification::make()->title(__('candidate_profiles.notifications.duplicated', ['name' => $copy->name]))->success()->send();
                    }),
            ])
            ->defaultSort('is_default', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCandidateProfiles::route('/'),
            'create' => CreateCandidateProfile::route('/create'),
            'edit' => EditCandidateProfile::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('candidate_profiles.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('candidate_profiles.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('candidate_profiles.model.plural');
    }
}
