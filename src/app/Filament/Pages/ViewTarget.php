<?php

namespace App\Filament\Pages;

use App\Enums\TargetStatus;
use App\Models\Target;
use App\Services\Pipeline\TargetClosure;
use App\Services\Templates\TemplateRepository;
use App\Support\BilingualText;
use App\Support\WorkContext;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Gate;

class ViewTarget extends Page
{
    protected static ?string $slug = 'target';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEye;

    protected string $view = 'filament.pages.view-target';

    public ?Target $target = null;

    /** @var array<string, mixed> */
    public array $template = [];

    public function mount(): void
    {
        $id = request()->query('target');
        $user = auth()->user();
        $target = is_numeric($id)
            ? $user?->targets()->whereKey((int) $id)->first()
            : app(WorkContext::class)->target();

        if ($target === null) {
            $this->redirect(Targets::getUrl());

            return;
        }

        Gate::authorize('view', $target);

        $this->target = $target;
        app(WorkContext::class)->setTarget($target);

        $definition = $target->template_key !== null
            ? app(TemplateRepository::class)->find($target->template_key)
            : null;

        $this->template = is_array($definition) ? $definition : [];
    }

    public function getTitle(): string|Htmlable
    {
        if ($this->target === null) {
            return __('targets.view.title');
        }

        return $this->target->role_title;
    }

    public function getHeading(): string|Htmlable|null
    {
        if ($this->target === null) {
            return null;
        }

        return $this->target->role_title;
    }

    public function getSubheading(): string|Htmlable|null
    {
        if ($this->target === null) {
            return null;
        }

        return $this->target->company_name.' · '.$this->target->status->getLabel();
    }

    public function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(__('targets.actions.edit'))
                ->icon('heroicon-o-pencil-square')
                ->fillForm(fn (): array => [
                    'role_title' => $this->target?->role_title,
                    'company_name' => $this->target?->company_name,
                    'location' => $this->target?->location,
                    'target_ready_date' => $this->target?->target_ready_date?->toDateString(),
                    'application_deadline' => $this->target?->application_deadline?->toDateString(),
                    'weekly_hours_allocation' => $this->target?->weekly_hours_allocation,
                ])
                ->schema([
                    TextInput::make('role_title')->label(__('targets.fields.role_title'))->required(),
                    TextInput::make('company_name')->label(__('targets.fields.company_name'))->required(),
                    TextInput::make('location')->label(__('targets.fields.location')),
                    DatePicker::make('application_deadline')->label(__('targets.fields.application_deadline')),
                    DatePicker::make('target_ready_date')->label(__('targets.fields.target_ready_date')),
                    TextInput::make('weekly_hours_allocation')->label(__('targets.fields.weekly_hours_allocation'))->numeric(),
                ])
                ->action(function (array $data): void {
                    $this->target?->update($data);

                    if (isset($data['weekly_hours_allocation'])) {
                        $this->target?->update(['weekly_hours' => $data['weekly_hours_allocation']]);
                    }

                    Notification::make()->title(__('targets.notifications.updated'))->success()->send();
                }),
            Action::make('first90')
                ->label(__('targets.actions.first90'))
                ->icon('heroicon-o-arrow-right-circle')
                ->color('gray')
                ->visible(fn (): bool => $this->target?->status === TargetStatus::Accepted)
                ->url(fn (): string => TargetTransfer::getUrl(['target' => $this->target?->id])),
            Action::make('close')
                ->label(__('targets.actions.close'))
                ->icon('heroicon-o-flag')
                ->color('gray')
                ->schema([
                    Select::make('status')
                        ->label(__('targets.fields.status'))
                        ->options([
                            TargetStatus::Accepted->value => TargetStatus::Accepted->getLabel(),
                            TargetStatus::Rejected->value => TargetStatus::Rejected->getLabel(),
                            TargetStatus::Withdrawn->value => TargetStatus::Withdrawn->getLabel(),
                        ])
                        ->required(),
                    Textarea::make('what_worked')->label(__('targets.closure.what_worked'))->rows(3),
                    Textarea::make('what_failed')->label(__('targets.closure.what_failed'))->rows(3),
                    TagsInput::make('gaps')->label(__('targets.closure.gaps')),
                    Textarea::make('lessons')->label(__('targets.closure.lessons'))->rows(3),
                ])
                ->action(function (array $data): void {
                    $status = $data['status'] instanceof TargetStatus
                        ? $data['status']
                        : TargetStatus::from((string) $data['status']);

                    if ($this->target !== null) {
                        app(TargetClosure::class)->close($this->target, $status, $data);
                        $this->target->refresh();
                    }

                    Notification::make()->title(__('targets.notifications.closed'))->success()->send();
                }),
            Action::make('status')
                ->label(__('targets.actions.change_status'))
                ->icon('heroicon-o-arrow-path')
                ->schema([
                    Select::make('status')
                        ->label(__('targets.fields.status'))
                        ->options(TargetStatus::class)
                        ->default(fn (): string => $this->target?->status->value ?? TargetStatus::Preparing->value)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $status = $data['status'] instanceof TargetStatus
                        ? $data['status']
                        : TargetStatus::from((string) $data['status']);

                    $this->target?->update(['status' => $status]);
                    Notification::make()->title(__('targets.notifications.status_changed'))->success()->send();
                }),
        ];
    }

    public function getDaysLeft(): ?int
    {
        if ($this->target?->target_ready_date === null) {
            return null;
        }

        $days = (int) now()->startOfDay()->diffInDays($this->target->target_ready_date, false);

        return max(0, $days);
    }

    /** @return array<int, string> */
    public function getTemplatePhaseNames(): array
    {
        $phases = $this->template['phases'] ?? [];

        if (! is_array($phases)) {
            return [];
        }

        return collect($phases)
            ->map(fn (mixed $phase): string => is_array($phase)
                ? BilingualText::get($phase['name'] ?? '')
                : '')
            ->filter()
            ->values()
            ->all();
    }
}
