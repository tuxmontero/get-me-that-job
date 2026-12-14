<?php

namespace App\Filament\Pages;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use App\Services\Pipeline\FollowUpAdvisor;
use App\Services\Pipeline\PipelineBoard;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class Pipeline extends Page
{
    protected static ?string $slug = 'pipeline';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 27;

    protected string $view = 'filament.pages.pipeline';

    public function getTitle(): string|Htmlable
    {
        return __('applications.pipeline.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('applications.pipeline.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('applications.pipeline.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('applications.pipeline.navigation');
    }

    /** @return array<string, array{label: string, applications: Collection<int, Application>}> */
    public function columns(): array
    {
        return Auth::user() instanceof User ? app(PipelineBoard::class)->columns(Auth::user()) : [];
    }

    /** @return array<string, int> */
    public function summary(): array
    {
        return Auth::user() instanceof User ? app(PipelineBoard::class)->summary(Auth::user()) : ['total' => 0, 'active' => 0, 'interviews' => 0];
    }

    /** @return array<int, array<string, mixed>> */
    public function suggestions(): array
    {
        return Auth::user() instanceof User
            ? app(FollowUpAdvisor::class)->suggestions(Auth::user(), app()->getLocale())
            : [];
    }

    public function move(int $applicationId, string $status): void
    {
        $user = Auth::user();
        $application = $user instanceof User ? Application::query()->where('user_id', $user->id)->find($applicationId) : null;
        $target = ApplicationStatus::tryFrom($status);

        if ($application === null || $target === null) {
            return;
        }

        app(PipelineBoard::class)->move($application, $target);
        Notification::make()->title(__('applications.notifications.moved', ['status' => $target->getLabel()]))->success()->send();
    }

    public function markSent(string $kind, int $applicationId, ?int $roundId = null): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $application = Application::query()->where('user_id', $user->id)->find($applicationId);

        if ($application === null) {
            return;
        }

        app(FollowUpAdvisor::class)->markSent([
            'kind' => $kind,
            'application_id' => $application->id,
            'round_id' => $roundId,
        ]);

        Notification::make()->title(__('applications.notifications.follow_up_sent'))->success()->send();
    }
}
