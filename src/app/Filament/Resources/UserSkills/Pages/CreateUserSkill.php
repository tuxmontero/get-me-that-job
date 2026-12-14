<?php

namespace App\Filament\Resources\UserSkills\Pages;

use App\Filament\Resources\UserSkills\UserSkillResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUserSkill extends CreateRecord
{
    protected static string $resource = UserSkillResource::class;

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();
        $data['source'] = 'self';
        $data['last_assessed_on'] = $data['last_assessed_on'] ?? now()->toDateString();

        return $data;
    }
}
