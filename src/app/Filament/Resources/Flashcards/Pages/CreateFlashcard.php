<?php

namespace App\Filament\Resources\Flashcards\Pages;

use App\Filament\Resources\Flashcards\FlashcardResource;
use App\Models\Flashcard;
use App\Services\Exams\FlashcardExpander;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateFlashcard extends CreateRecord
{
    protected static string $resource = FlashcardResource::class;

    protected function afterCreate(): void
    {
        if ($this->getRecord() instanceof Flashcard) {
            app(FlashcardExpander::class)->expand($this->getRecord());
        }
    }

    protected function getFormActions(): array
    {
        return array_merge(parent::getFormActions(), [
            Action::make('createAnother')
                ->label(__('cards.actions.create_another'))
                ->action('create'),
        ]);
    }
}
