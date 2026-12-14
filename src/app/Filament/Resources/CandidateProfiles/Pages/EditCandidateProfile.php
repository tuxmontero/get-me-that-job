<?php

namespace App\Filament\Resources\CandidateProfiles\Pages;

use App\Filament\Resources\CandidateProfiles\CandidateProfileResource;
use App\Models\CandidateProfile;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;

class EditCandidateProfile extends EditRecord
{
    protected static string $resource = CandidateProfileResource::class;

    /** @var array<string, mixed> */
    protected array $highlights = [];

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $profile = $this->getRecord();

        if (! $profile instanceof CandidateProfile) {
            return $data;
        }

        $data['experience_ids'] = $profile->experiences()->pluck('profile_experiences.id')->all();
        $data['story_ids'] = $profile->stories()->pluck('stories.id')->all();
        $data['portfolio_project_ids'] = $profile->portfolioProjects()->pluck('portfolio_projects.id')->all();

        return $data;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->highlights = [
            'experience_ids' => is_array($data['experience_ids'] ?? null) ? $data['experience_ids'] : [],
            'story_ids' => is_array($data['story_ids'] ?? null) ? $data['story_ids'] : [],
            'portfolio_project_ids' => is_array($data['portfolio_project_ids'] ?? null) ? $data['portfolio_project_ids'] : [],
        ];

        unset($data['experience_ids'], $data['story_ids'], $data['portfolio_project_ids']);

        $record = $this->getRecord();

        if ($record instanceof CandidateProfile && (bool) ($data['is_default'] ?? false)) {
            CandidateProfile::query()
                ->where('user_id', auth()->id())
                ->whereKeyNot($record->id)
                ->update(['is_default' => false]);
        }

        return $data;
    }

    protected function afterSave(): void
    {
        $profile = $this->getRecord();

        if (! $profile instanceof CandidateProfile) {
            return;
        }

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

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
