<?php

namespace App\Filament\Pages;

use App\Models\Target;
use App\Support\ActiveTarget;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

class Targets extends Page
{
    protected static ?string $slug = 'targets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = -15;

    protected string $view = 'filament.pages.targets';

    public function getTitle(): string|Htmlable
    {
        return __('targets.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('targets.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('targets.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('targets.navigation');
    }

    /** @return Collection<int, Target> */
    public function getTargets(): Collection
    {
        $user = auth()->user();

        if ($user === null) {
            return collect();
        }

        return app(WorkContext::class)
            ->targetsQuery()
            ->with(['candidateProfile'])
            ->withCount(['requirements'])
            ->orderByRaw("case when status = 'preparing' then 0 when status = 'researching' then 1 else 2 end")
            ->latest('id')
            ->get();
    }

    public function getActiveTargetId(): ?int
    {
        return app(ActiveTarget::class)->id();
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('createTarget')
                ->label(__('targets.actions.create'))
                ->icon('heroicon-o-plus')
                ->url(CreateTarget::getUrl()),
            Action::make('hours')
                ->label(__('work_context.hours.action'))
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->url(HoursAllocation::getUrl()),
        ];
    }
}
