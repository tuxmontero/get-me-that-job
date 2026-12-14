<?php

namespace App\Filament\Resources\Flashcards;

use App\Enums\FlashcardType;
use App\Filament\Resources\Flashcards\Pages\CreateFlashcard;
use App\Filament\Resources\Flashcards\Pages\EditFlashcard;
use App\Filament\Resources\Flashcards\Pages\ListFlashcards;
use App\Models\Deck;
use App\Models\Flashcard;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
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

class FlashcardResource extends Resource
{
    protected static ?string $model = Flashcard::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 24;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('deck_id')->label(__('cards.fields.deck'))->options(fn (): array => Deck::query()->where('user_id', auth()->id())->orderBy('name')->pluck('name', 'id')->all())->searchable()->required(),
            Select::make('type')->label(__('cards.fields.type'))->options(fn (): array => collect(FlashcardType::cases())->mapWithKeys(fn (FlashcardType $type): array => [$type->value => $type->getLabel()])->all())->default('basic')->required()->live(),
            Textarea::make('front')->label(__('cards.fields.front'))->rows(5)->required()->columnSpanFull(),
            Textarea::make('back')->label(__('cards.fields.back'))->rows(5)->required()->columnSpanFull(),
            Textarea::make('extra')->label(__('cards.fields.extra'))->rows(3)->columnSpanFull(),
            TextInput::make('language')->label(__('cards.fields.language'))->default('en')->maxLength(5),
            TagsInput::make('tags')->label(__('cards.fields.tags')),
            FileUpload::make('media')->label(__('cards.fields.media'))->disk('local')->directory('flashcards')->multiple()->image()->columnSpanFull(),
            Select::make('status')->label(__('cards.fields.status'))->options(['active' => __('cards.status.active'), 'suspended' => __('cards.status.suspended')])->default('active'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('front')->label(__('cards.fields.front'))->limit(70)->searchable()->wrap(),
            TextColumn::make('deck.name')->label(__('cards.fields.deck'))->sortable(),
            TextColumn::make('type')->label(__('cards.fields.type'))->badge()->formatStateUsing(fn (mixed $state): string => $state instanceof FlashcardType ? $state->getLabel() : (string) $state),
            TextColumn::make('status')->label(__('cards.fields.status'))->badge(),
            TextColumn::make('language')->label(__('cards.fields.language'))->badge(),
        ])->filters([
            SelectFilter::make('deck_id')->label(__('cards.fields.deck'))->options(fn (): array => Deck::query()->where('user_id', auth()->id())->pluck('name', 'id')->all()),
            SelectFilter::make('status')->options(['active' => __('cards.status.active'), 'suspended' => __('cards.status.suspended')]),
        ])->defaultSort('id', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('deck', fn (Builder $query) => $query->where('user_id', auth()->id()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFlashcards::route('/'),
            'create' => CreateFlashcard::route('/create'),
            'edit' => EditFlashcard::route('/{record}/edit'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('cards.navigation.cards');
    }
}
