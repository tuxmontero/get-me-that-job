<?php

namespace App\Filament\Resources\BankQuestions;

use App\Enums\Difficulty;
use App\Enums\QuestionStatus;
use App\Enums\QuestionType;
use App\Filament\Pages\Study;
use App\Filament\Resources\BankQuestions\Pages\ListBankQuestions;
use App\Models\BankQuestion;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BankQuestionResource extends Resource
{
    protected static ?string $model = BankQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 20;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prompt')
                    ->label(__('bank.fields.prompt'))
                    ->limit(80)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('topics.name')
                    ->label(__('bank.fields.topics'))
                    ->formatStateUsing(fn (mixed $state): string => is_array($state) ? (string) ($state['es'] ?? $state['en'] ?? '') : (string) $state)
                    ->limit(1)
                    ->badge()
                    ->toggleable(),
                TextColumn::make('difficulty')
                    ->label(__('bank.fields.difficulty'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof Difficulty ? $state->getLabel() : (string) $state)
                    ->color(fn (mixed $state): string => ($state instanceof Difficulty ? $state->value : (int) $state) >= 3 ? 'warning' : 'gray'),
                TextColumn::make('type')
                    ->label(__('bank.fields.type'))
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof QuestionType ? $state->getLabel() : (string) $state),
                TextColumn::make('language')
                    ->label(__('bank.fields.language'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => strtoupper((string) $state)),
                TextColumn::make('source.name')
                    ->label(__('bank.fields.source'))
                    ->limit(30)
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('bank.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (mixed $state): string => $state instanceof QuestionStatus ? $state->getLabel() : (string) $state),
            ])
            ->filters([
                SelectFilter::make('difficulty')
                    ->label(__('bank.fields.difficulty'))
                    ->options(fn (): array => collect(Difficulty::cases())->mapWithKeys(fn (Difficulty $case): array => [$case->value => $case->getLabel()])->all()),
                SelectFilter::make('type')
                    ->label(__('bank.fields.type'))
                    ->options(fn (): array => collect(QuestionType::cases())->mapWithKeys(fn (QuestionType $case): array => [$case->value => $case->getLabel()])->all()),
                SelectFilter::make('status')
                    ->label(__('bank.fields.status'))
                    ->options(fn (): array => collect(QuestionStatus::cases())->mapWithKeys(fn (QuestionStatus $case): array => [$case->value => $case->getLabel()])->all()),
            ])
            ->actions([
                Action::make('view')
                    ->label(__('bank.actions.view'))
                    ->icon('heroicon-o-eye')
                    ->modalContent(fn (BankQuestion $record) => view('filament.pages.bank-question-preview', ['question' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('bank.actions.close')),
                Action::make('practice')
                    ->label(__('bank.actions.practice'))
                    ->icon('heroicon-o-play')
                    ->url(fn (BankQuestion $record): string => Study::getUrl(['question' => $record->id])),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['topics', 'source']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBankQuestions::route('/'),
        ];
    }

    public static function getNavigationLabel(): string
    {
        return __('bank.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('bank.model.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('bank.model.plural');
    }
}
