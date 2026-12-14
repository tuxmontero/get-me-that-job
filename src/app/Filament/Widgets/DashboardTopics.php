<?php

namespace App\Filament\Widgets;

use App\Models\Target;
use App\Services\Dashboard\DashboardMetrics;
use App\Support\WorkContext;
use Filament\Widgets\Widget;

class DashboardTopics extends Widget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.dashboard-topics';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $target = app(WorkContext::class)->target();

        return [
            'metrics' => $target instanceof Target ? app(DashboardMetrics::class)->forTarget($target) : null,
        ];
    }
}
