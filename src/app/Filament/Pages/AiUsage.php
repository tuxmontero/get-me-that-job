<?php

namespace App\Filament\Pages;

use App\Enums\AiRunStatus;
use App\Models\AiRun;
use App\Services\Ai\AiBudget;
use App\Services\Ai\AiCredential;
use App\Services\Ai\AiRunner;
use App\Services\Ai\ModelCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class AiUsage extends Page
{
    protected static ?string $slug = 'ai-usage';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.ai-usage';

    public function getTitle(): string|Htmlable
    {
        return __('ai.usage.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('ai.usage.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('ai.usage.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('ai.usage.navigation');
    }

    public function isConfigured(): bool
    {
        return app(AiCredential::class)->configured(Auth::user());
    }

    /** @return array<string, float|bool|null> */
    public function budgetStatus(): array
    {
        return app(AiBudget::class)->status(Auth::user());
    }

    /** @return Collection<int, AiRun> */
    public function runs(): Collection
    {
        return AiRun::query()
            ->where('user_id', Auth::id())
            ->latest('id')
            ->limit(30)
            ->get();
    }

    /** @return array<string, float> */
    public function spendByTask(): array
    {
        return AiRun::query()->where('user_id', Auth::id())
            ->selectRaw('task, sum(cost_usd) as amount')
            ->groupBy('task')->orderByDesc('amount')
            ->pluck('amount', 'task')->map(fn (mixed $value): float => (float) $value)->all();
    }

    /** @return array<string, float> */
    public function spendByModel(): array
    {
        return AiRun::query()->where('user_id', Auth::id())
            ->selectRaw('model, sum(cost_usd) as amount')
            ->groupBy('model')->orderByDesc('amount')
            ->pluck('amount', 'model')->map(fn (mixed $value): float => (float) $value)->all();
    }

    /** @return array<string, float> */
    public function spendByTarget(): array
    {
        $rows = AiRun::query()->where('user_id', Auth::id())
            ->whereNotNull('target_id')
            ->selectRaw('target_id, sum(cost_usd) as amount')
            ->groupBy('target_id')->orderByDesc('amount')
            ->pluck('amount', 'target_id');

        $names = Auth::user()?->targets()->pluck('role_title', 'id') ?? collect();

        return $rows->mapWithKeys(fn (mixed $value, mixed $id): array => [
            (string) ($names[(int) $id] ?? '#'.(int) $id) => (float) $value,
        ])->all();
    }

    public function cancelRun(int $runId): void
    {
        $run = AiRun::query()->where('user_id', Auth::id())->find($runId);

        if ($run === null) {
            return;
        }

        app(AiRunner::class)->cancel($run);

        Notification::make()->title(__('ai.usage.notifications.cancelled'))->success()->send();
    }

    public function clearCatalogCache(): void
    {
        app(ModelCatalog::class)->forget(app(AiCredential::class)->keyFor(Auth::user()));

        Notification::make()->title(__('ai.usage.notifications.cache_cleared'))->success()->send();
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('settings')
                ->label(__('ai.usage.actions.settings'))
                ->icon('heroicon-o-cog-6-tooth')
                ->url(AiSettings::getUrl()),
            Action::make('clearCache')
                ->label(__('ai.usage.actions.clear_cache'))
                ->icon('heroicon-o-arrow-path')
                ->requiresConfirmation()
                ->action(fn () => $this->clearCatalogCache()),
        ];
    }

    /** @return array<string, string> */
    public function statusColors(): array
    {
        return [
            AiRunStatus::Queued->value => 'gray',
            AiRunStatus::Running->value => 'warning',
            AiRunStatus::Completed->value => 'success',
            AiRunStatus::Failed->value => 'danger',
            AiRunStatus::Cancelled->value => 'gray',
        ];
    }
}
