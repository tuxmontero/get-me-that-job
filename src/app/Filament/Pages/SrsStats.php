<?php

namespace App\Filament\Pages;

use App\Models\FsrsParameterSet;
use App\Models\User;
use App\Services\Exams\SrsOptimizer;
use App\Services\Exams\SrsStats as StatsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class SrsStats extends Page
{
    protected static ?string $slug = 'srs-stats';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 25;

    protected string $view = 'filament.pages.srs-stats';

    public function getTitle(): string|Htmlable
    {
        return __('cards.stats.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('cards.stats.heading');
    }

    public static function getNavigationLabel(): string
    {
        return __('cards.stats.navigation');
    }

    /** @return array<string, mixed> */
    public function overview(): array
    {
        $user = Auth::user();

        return $user instanceof User ? app(StatsService::class)->overview($user) : [];
    }

    /** @return array<int, FsrsParameterSet> */
    public function parameterSets(): array
    {
        $user = Auth::user();

        return $user instanceof User
            ? FsrsParameterSet::query()->where('user_id', $user->id)->latest('id')->get()->all()
            : [];
    }

    public function importParameters(): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        try {
            $set = app(SrsOptimizer::class)->import($user);
        } catch (\Throwable $exception) {
            Notification::make()->title($exception->getMessage())->danger()->send();

            return;
        }

        Notification::make()
            ->title($set !== null ? __('cards.stats.imported', ['id' => $set->id]) : __('cards.stats.no_parameters'))
            ->{$set !== null ? 'success' : 'warning'}()
            ->send();
    }

    public function activate(int $id): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $set = FsrsParameterSet::query()->where('user_id', $user->id)->find($id);

        if ($set === null) {
            return;
        }

        app(SrsOptimizer::class)->activate($set);
        Notification::make()->title(__('cards.stats.activated', ['id' => $set->id]))->success()->send();
    }
}
