<?php

namespace App\Filament\Resources\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\RoundType;
use App\Filament\Resources\Applications\Pages\CreateApplication;
use App\Filament\Resources\Applications\Pages\EditApplication;
use App\Filament\Resources\Applications\Pages\ListApplications;
use App\Models\Application;
use App\Models\CandidateCv;
use App\Models\Target;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ApplicationResource extends Resource
{
    protected static ?string $model = Application::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 28;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('target_id')
                ->label(__('applications.fields.target'))
                ->options(fn (): array => Target::query()->where('user_id', auth()->id())->orderBy('company_name')->get()->mapWithKeys(fn (Target $target): array => [$target->id => $target->company_name.' · '.$target->role_title])->all())
                ->searchable()
                ->required(),
            Select::make('status')
                ->label(__('applications.fields.status'))
                ->options(ApplicationStatus::class)
                ->default(ApplicationStatus::Draft->value)
                ->required(),
            DatePicker::make('applied_on')->label(__('applications.fields.applied_on')),
            TextInput::make('channel')->label(__('applications.fields.channel')),
            Select::make('cv_version_id')
                ->label(__('applications.fields.cv'))
                ->options(fn (): array => CandidateCv::query()
                    ->whereHas('profile', fn ($query) => $query->where('user_id', auth()->id()))
                    ->orderByDesc('version')
                    ->get()
                    ->mapWithKeys(fn (CandidateCv $cv): array => [$cv->id => $cv->filename.' (v'.$cv->version.')'])
                    ->all()),
            DatePicker::make('follow_up_sent_on')->label(__('applications.fields.follow_up_sent_on')),
            Textarea::make('cover_letter')->label(__('applications.fields.cover_letter'))->rows(5)->columnSpanFull(),
            Repeater::make('rounds')
                ->relationship()
                ->label(__('applications.fields.rounds'))
                ->schema([
                    Select::make('round_type')->label(__('applications.fields.round_type'))->options(RoundType::class)->required(),
                    DateTimePicker::make('scheduled_at')->label(__('applications.fields.scheduled_at')),
                    TextInput::make('outcome')->label(__('applications.fields.outcome')),
                    DatePicker::make('follow_up_sent_on')->label(__('applications.fields.follow_up_sent_on')),
                    Repeater::make('interviewers')
                        ->label(__('applications.fields.interviewers'))
                        ->schema([
                            TextInput::make('name')->label(__('applications.fields.interviewer_name'))->required(),
                            TextInput::make('role')->label(__('applications.fields.interviewer_role')),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),
                    TagsInput::make('prep_checklist')->label(__('applications.fields.prep_checklist'))->columnSpanFull(),
                    Textarea::make('debrief.notes')->label(__('applications.fields.debrief'))->rows(3)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull()
                ->collapsible(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('target.company_name')->label(__('applications.fields.company'))->searchable()->sortable(),
            TextColumn::make('target.role_title')->label(__('applications.fields.role'))->limit(40)->searchable(),
            TextColumn::make('status')->label(__('applications.fields.status'))->badge(),
            TextColumn::make('applied_on')->label(__('applications.fields.applied_on'))->date()->sortable(),
            TextColumn::make('rounds_count')->counts('rounds')->label(__('applications.fields.rounds')),
            TextColumn::make('follow_up_sent_on')->label(__('applications.fields.follow_up_sent_on'))->date()->toggleable(),
        ])->filters([
            SelectFilter::make('status')->label(__('applications.fields.status'))->options(ApplicationStatus::class),
        ])->defaultSort('updated_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id())->with('target');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApplications::route('/'),
            'create' => CreateApplication::route('/create'),
            'edit' => EditApplication::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('applications.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('applications.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('applications.model.plural');
    }
}
