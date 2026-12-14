<?php

namespace App\Filament\Resources\Decks;

use App\Filament\Resources\Decks\Pages\CreateDeck;
use App\Filament\Resources\Decks\Pages\EditDeck;
use App\Filament\Resources\Decks\Pages\ListDecks;
use App\Models\Deck;
use App\Models\ExamTopic;
use App\Models\Skill;
use App\Models\Target;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DeckResource extends Resource
{
    protected static ?string $model = Deck::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 23;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label(__('cards.fields.name'))->required()->maxLength(255),
            Textarea::make('description')->label(__('cards.fields.description'))->rows(3),
            Select::make('parent_id')
                ->label(__('cards.fields.parent'))
                ->options(fn (): array => Deck::query()->where('user_id', auth()->id())->orderBy('name')->pluck('name', 'id')->all())
                ->searchable(),
            Select::make('exam_topic_id')
                ->label(__('cards.fields.topic'))
                ->options(fn (): array => ExamTopic::query()->orderBy('slug')->get()->mapWithKeys(fn (ExamTopic $topic): array => [
                    $topic->id => is_array($topic->name) ? (string) ($topic->name['es'] ?? $topic->name['en'] ?? $topic->slug) : (string) $topic->name,
                ])->all())
                ->searchable(),
            Select::make('skill_id')->label(__('cards.fields.skill'))->options(fn (): array => Skill::query()->orderBy('slug')->pluck('slug', 'id')->all())->searchable(),
            Select::make('target_id')->label(__('cards.fields.target'))->options(fn (): array => Target::query()->where('user_id', auth()->id())->pluck('role_title', 'id')->all())->searchable(),
            Select::make('source')->label(__('cards.fields.source'))->options(['user' => __('cards.sources.user'), 'ai' => __('cards.sources.ai'), 'seed' => __('cards.sources.seed'), 'anki_import' => __('cards.sources.anki'), 'file_import' => __('cards.sources.file')])->default('user')->required(),
            TextInput::make('license')->label(__('cards.fields.license')),
            Toggle::make('redistributable')->label(__('cards.fields.redistributable')),
            TextInput::make('settings.desired_retention')->label(__('cards.fields.retention'))->numeric()->minValue(0.7)->maxValue(0.99)->default(0.9),
            TextInput::make('settings.new_per_day')->label(__('cards.fields.new_per_day'))->numeric()->integer()->default(20),
            TextInput::make('settings.reviews_per_day')->label(__('cards.fields.reviews_per_day'))->numeric()->integer()->default(200),
            TextInput::make('settings.maximum_interval')->label(__('cards.fields.maximum_interval'))->numeric()->integer()->default(36500),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label(__('cards.fields.name'))->searchable()->sortable(),
            TextColumn::make('cards_count')->counts('cards')->label(__('cards.fields.cards')),
            TextColumn::make('topic.name')->label(__('cards.fields.topic'))->formatStateUsing(fn (mixed $state): string => is_array($state) ? (string) ($state['es'] ?? $state['en'] ?? '') : (string) $state)->toggleable(),
            TextColumn::make('source')->label(__('cards.fields.source'))->badge(),
            TextColumn::make('target.role_title')->label(__('cards.fields.target'))->toggleable(),
        ])->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDecks::route('/'),
            'create' => CreateDeck::route('/create'),
            'edit' => EditDeck::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('cards.navigation.decks');
    }
}
