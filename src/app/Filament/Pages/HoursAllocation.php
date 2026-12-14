<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Planning\AllocationExceededException;
use App\Services\Planning\WeeklyHoursAllocator;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class HoursAllocation extends Page
{
    protected static ?string $slug = 'hours';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = -14;

    protected string $view = 'filament.pages.hours-allocation';

    /** @var array<int, float|string> */
    public array $allocations = [];

    public function mount(): void
    {
        foreach (app(WeeklyHoursAllocator::class)->activeTargets(Auth::user()) as $target) {
            $this->allocations[$target->id] = (float) ($target->weekly_hours_allocation ?? 0);
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('work_context.hours.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('work_context.hours.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('work_context.hours.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('work_context.hours.navigation');
    }

    public function save(): void
    {
        /** @var User $user */
        $user = Auth::user();
        $allocator = app(WeeklyHoursAllocator::class);

        try {
            DB::transaction(function () use ($user, $allocator): void {
                foreach ($this->allocations as $targetId => $hours) {
                    $target = $user->targets()->whereKey((int) $targetId)->first();

                    if ($target === null) {
                        continue;
                    }

                    $allocator->assertCanAllocate($user, $target, (float) $hours);
                }

                foreach ($this->allocations as $targetId => $hours) {
                    $target = $user->targets()->whereKey((int) $targetId)->first();

                    if ($target !== null) {
                        $allocator->setAllocation($user, $target, (float) $hours);
                    }
                }
            });
        } catch (AllocationExceededException $exception) {
            Notification::make()->title(__('work_context.hours.errors.title'))->body($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()->title(__('work_context.hours.notifications.saved'))->success()->send();
        $this->mount();
    }

    /** @return array<string, mixed> */
    public function summary(): array
    {
        return app(WeeklyHoursAllocator::class)->summary(Auth::user());
    }

    public function getHeaderActions(): array
    {
        return [];
    }
}
