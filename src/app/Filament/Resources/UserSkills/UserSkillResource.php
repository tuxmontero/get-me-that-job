<?php

namespace App\Filament\Resources\UserSkills;

use App\Enums\SkillCategory;
use App\Enums\SkillLevel;
use App\Filament\Resources\UserSkills\Pages\CreateUserSkill;
use App\Filament\Resources\UserSkills\Pages\EditUserSkill;
use App\Filament\Resources\UserSkills\Pages\ListUserSkills;
use App\Models\Skill;
use App\Models\UserSkill;
use App\Services\Skills\SkillSearch;
use App\Support\BilingualText;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserSkillResource extends Resource
{
    protected static ?string $model = UserSkill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = -12;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('skill_id')
                    ->label(__('skills.fields.skill'))
                    ->searchable()
                    ->required()
                    ->options(fn (): array => app(SkillSearch::class)
                        ->search('')
                        ->mapWithKeys(fn (Skill $skill): array => [
                            $skill->id => BilingualText::get($skill->name).' · '.$skill->category->getLabel(),
                        ])
                        ->all())
                    ->getSearchResultsUsing(fn (string $search): array => app(SkillSearch::class)
                        ->search($search)
                        ->mapWithKeys(fn (Skill $skill): array => [
                            $skill->id => BilingualText::get($skill->name).' · '.$skill->category->getLabel(),
                        ])
                        ->all())
                    ->getOptionLabelFromRecordUsing(fn (Skill $record): string => BilingualText::get($record->name))
                    ->helperText(__('skills.helpers.skill'))
                    ->columnSpanFull(),
                Select::make('level')
                    ->label(__('skills.fields.level'))
                    ->options(fn (): array => collect(SkillLevel::cases())
                        ->mapWithKeys(fn (SkillLevel $level): array => [$level->value => $level->getLabel()])
                        ->all())
                    ->default(0)
                    ->required()
                    ->live(),
                DatePicker::make('last_assessed_on')
                    ->label(__('skills.fields.last_assessed_on'))
                    ->default(now()->toDateString()),
                Placeholder::make('level_anchor')
                    ->label(__('skills.fields.anchor'))
                    ->content(fn (Get $get): string => __('skills.anchors.'.(int) ($get('level') ?? 0)))
                    ->columnSpanFull(),
                Textarea::make('evidence')
                    ->label(__('skills.fields.evidence'))
                    ->helperText(__('skills.helpers.evidence'))
                    ->rows(4)
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('skill.name')
                    ->label(__('skills.fields.skill'))
                    ->formatStateUsing(fn (mixed $state): string => is_array($state) ? BilingualText::get($state) : (string) $state)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('skill.category')
                    ->label(__('skills.fields.category'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof SkillCategory ? $state->getLabel() : (string) $state),
                TextColumn::make('level')
                    ->label(__('skills.fields.level'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => SkillLevel::from((int) $state)->getLabel())
                    ->color(fn (mixed $state): string => (int) $state >= 3 ? 'success' : ((int) $state === 2 ? 'warning' : 'gray')),
                TextColumn::make('last_assessed_on')
                    ->label(__('skills.fields.last_assessed_on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('evidence')
                    ->label(__('skills.fields.evidence'))
                    ->limit(50)
                    ->toggleable(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $userId = auth()->id();

        return parent::getEloquentQuery()
            ->when($userId !== null, fn (Builder $query): Builder => $query->where('user_id', $userId))
            ->when($userId === null, fn (Builder $query): Builder => $query->whereRaw('1 = 0'));
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUserSkills::route('/'),
            'create' => CreateUserSkill::route('/create'),
            'edit' => EditUserSkill::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('skills.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('skills.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('skills.model.plural');
    }
}
