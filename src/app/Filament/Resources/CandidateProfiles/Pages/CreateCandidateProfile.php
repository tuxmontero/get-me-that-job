<?php

namespace App\Filament\Resources\CandidateProfiles\Pages;

use App\Filament\Resources\CandidateProfiles\CandidateProfileResource;
use App\Models\CandidateProfile;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;

class CreateCandidateProfile extends CreateRecord
{
    protected static string $resource = CandidateProfileResource::class;

    /** @var array<string, mixed> */
    protected array $highlights = [];

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->highlights = [
            'experience_ids' => is_array($data['experience_ids'] ?? null) ? $data['experience_ids'] : [],
            'story_ids' => is_array($data['story_ids'] ?? null) ? $data['story_ids'] : [],
            'portfolio_project_ids' => is_array($data['portfolio_project_ids'] ?? null) ? $data['portfolio_project_ids'] : [],
        ];

        unset($data['experience_ids'], $data['story_ids'], $data['portfolio_project_ids']);

        $data['user_id'] = auth()->id();

        if (! CandidateProfile::query()->where('user_id', auth()->id())->exists()) {
            $data['is_default'] = true;
        }

        if ((bool) ($data['is_default'] ?? false)) {
            CandidateProfile::query()->where('user_id', auth()->id())->update(['is_default' => false]);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if (! $record instanceof CandidateProfile) {
            return;
        }

        $this->syncHighlights($record);
    }

    protected function syncHighlights(CandidateProfile $profile): void
    {
        DB::transaction(function () use ($profile): void {
            $profile->experiences()->sync($this->pivotMap($this->highlights['experience_ids'] ?? []));
            $profile->stories()->sync($this->pivotMap($this->highlights['story_ids'] ?? []));
            $profile->portfolioProjects()->sync($this->pivotMap($this->highlights['portfolio_project_ids'] ?? []));
        });
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, array{order:int, highlight:bool}>
     */
    protected function pivotMap(array $ids): array
    {
        $map = [];

        foreach ($ids as $index => $id) {
            $map[(int) $id] = ['order' => $index + 1, 'highlight' => true];
        }

        return $map;
    }
}
