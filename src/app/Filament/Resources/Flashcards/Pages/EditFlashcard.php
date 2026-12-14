<?php

namespace App\Filament\Resources\Flashcards\Pages;

use App\Filament\Resources\Flashcards\FlashcardResource;
use App\Models\Flashcard;
use App\Services\Exams\FlashcardExpander;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFlashcard extends EditRecord
{
    protected static string $resource = FlashcardResource::class;

    protected function afterSave(): void
    {
        if ($this->getRecord() instanceof Flashcard) {
            app(FlashcardExpander::class)->expand($this->getRecord());
        }
    }

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
