<?php

namespace App\Filament\Widgets;

use App\Models\Target;
use App\Services\Dashboard\DashboardMetrics;
use App\Support\WorkContext;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardVerdicts extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $target = app(WorkContext::class)->target();

        if (! $target instanceof Target) {
            return [
                Stat::make(__('dashboard.no_target'), __('dashboard.no_target_description'))->color('gray'),
            ];
        }

        $metrics = app(DashboardMetrics::class)->forTarget($target);
        $verdicts = $metrics['verdicts'];
        $yesterday = $verdicts['yesterday'] ?? [];
        $week = $verdicts['week'] ?? [];
        $gate = $verdicts['gate'] ?? [];

        return [
            Stat::make(__('dashboard.stats.yesterday'), (string) ($yesterday['verdict'] ?? __('dashboard.no_data')))
                ->description($yesterday['score'] !== null ? __('dashboard.score', ['score' => $yesterday['score']]) : __('dashboard.no_data'))
                ->color($yesterday['verdict'] !== null ? 'gray' : 'gray'),
            Stat::make(__('dashboard.stats.week'), (string) ($week['verdict'] ?? __('dashboard.no_data')))
                ->description($week['score'] !== null ? __('dashboard.score', ['score' => $week['score']]) : __('dashboard.no_data')),
            Stat::make(__('dashboard.stats.gate'), (string) ($gate['name'] ?? __('dashboard.no_data')))
                ->description((string) ($gate['status'] ?? __('dashboard.no_data'))),
            Stat::make(__('dashboard.stats.streak'), (string) $verdicts['streak'])
                ->description(__('dashboard.stats.streak_description')),
            Stat::make(__('dashboard.stats.readiness'), number_format((float) $metrics['readiness']['index'], 1).' %')
                ->description(__('dashboard.stats.readiness_description')),
        ];
    }
}
