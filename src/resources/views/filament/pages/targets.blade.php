<x-filament-panels::page>
    @php
        $targets = $this->getTargets();
        $activeId = $this->getActiveTargetId();
    @endphp

    @if ($targets->isEmpty())
        <x-filament::section>
            <x-filament::empty-state
                :heading="__('targets.empty.heading')"
                :description="__('targets.empty.description')"
                icon="heroicon-o-briefcase"
            />
            <div style="margin-top: 1rem;">
                <x-filament::button tag="a" :href="\App\Filament\Pages\CreateTarget::getUrl()" icon="heroicon-o-plus">
                    {{ __('targets.actions.create') }}
                </x-filament::button>
            </div>
        </x-filament::section>
    @else
        <div style="display: grid; gap: 1rem;">
            @foreach ($targets as $target)
                @php
                    $statusColor = match ($target->status->value) {
                        'offer', 'accepted', 'ready_to_apply' => 'success',
                        'rejected', 'withdrawn' => 'danger',
                        'on_hold' => 'gray',
                        default => 'warning',
                    };
                    $daysLeft = $target->target_ready_date?->diffInDays(now(), false);
                @endphp
                <div style="padding: 1rem 1.15rem; border: 1px solid var(--gray-200); border-radius: .8rem; background: var(--gray-50);">
                    <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start;">
                        <div>
                            <div style="display: flex; align-items: center; gap: .5rem; flex-wrap: wrap;">
                                <span style="font-size: 1rem; font-weight: 650;">{{ $target->role_title }}</span>
                                <x-filament::badge :color="$statusColor" size="sm">{{ $target->status->getLabel() }}</x-filament::badge>
                                @if ($target->id === $activeId)
                                    <x-filament::badge color="info" size="sm">{{ __('targets.active') }}</x-filament::badge>
                                @endif
                            </div>
                            <div style="margin-top: .25rem; font-size: .85rem; color: var(--gray-600);">
                                {{ $target->company_name }} · {{ $target->location ?? __('targets.remote_unknown') }}
                                · {{ $target->work_mode->getLabel() }}
                            </div>
                            <div style="margin-top: .15rem; font-size: .76rem; color: var(--gray-500);">
                                {{ __('targets.card.profile', ['profile' => $target->candidateProfile?->name ?? '—']) }}
                            </div>
                            <div style="margin-top: .35rem; font-size: .78rem; color: var(--gray-500);">
                                {{ __('targets.card.requirements', ['count' => $target->requirements_count]) }}
                                @if ($target->readiness_index !== null)
                                    · {{ __('targets.card.readiness', ['value' => number_format($target->readiness_index, 0)]) }}
                                @endif
                                @if ($daysLeft !== null)
                                    · {{ __('targets.card.days_left', ['days' => max(0, (int) $daysLeft)]) }}
                                @endif
                            </div>
                        </div>
                        <div style="display: flex; gap: .5rem; flex-wrap: wrap; justify-content: flex-end;">
                            <x-filament::button size="sm" tag="a" :href="\App\Filament\Pages\ViewTarget::getUrl(['target' => $target->id])">
                                {{ __('targets.actions.open') }}
                            </x-filament::button>
                            @if ($target->id !== $activeId)
                                <x-filament::button
                                    size="sm"
                                    color="gray"
                                    tag="a"
                                    :href="route('targets.activate', ['target' => $target->id, 'redirect' => \App\Filament\Pages\Targets::getUrl()])"
                                >
                                    {{ __('targets.actions.activate') }}
                                </x-filament::button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
