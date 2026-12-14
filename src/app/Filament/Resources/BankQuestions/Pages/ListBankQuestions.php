<?php

namespace App\Filament\Resources\BankQuestions\Pages;

use App\Filament\Pages\ImportQuestions;
use App\Filament\Resources\BankQuestions\BankQuestionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListBankQuestions extends ListRecords
{
    protected static string $resource = BankQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label(__('bank.import.title'))
                ->icon('heroicon-o-arrow-up-tray')
                ->url(ImportQuestions::getUrl()),
        ];
    }
}
