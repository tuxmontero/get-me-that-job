<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Pages\Pipeline;
use App\Filament\Resources\Applications\ApplicationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApplications extends ListRecords
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pipeline')
                ->label(__('applications.actions.open_pipeline'))
                ->icon('heroicon-o-view-columns')
                ->url(Pipeline::getUrl()),
            CreateAction::make(),
        ];
    }
}
