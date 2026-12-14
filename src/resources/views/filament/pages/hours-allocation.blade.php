<x-filament-panels::page>
    @php $summary = $this->summary(); @endphp

    <div style="display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .75rem; margin-bottom: 1rem;">
        @foreach ([
            'total' => __('work_context.hours.stats.total'),
            'allocated' => __('work_context.hours.stats.allocated'),
            'shared' => __('work_context.hours.stats.shared'),
            'remaining' => __('work_context.hours.stats.remaining'),
        ] as $key => $label)
            <div style="padding: .85rem 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                <span style="display: block; font-size: .72rem; color: var(--gray-500); margin-bottom: .2rem;">{{ $label }}</span>
                <span style="font-size: 1.05rem; font-weight: 650;">{{ number_format((float) $summary[$key], 1) }} h</span>
            </div>
        @endforeach
    </div>

    @if ($summary['over'])
        <div style="padding: .9rem 1rem; margin-bottom: 1rem; border: 1px solid var(--danger-300); border-radius: .75rem; background: color-mix(in oklab, var(--danger-500) 10%, var(--gray-50)); font-size: .85rem;">
            {{ __('work_context.hours.errors.banner', ['over' => number_format((float) $summary['over_by'], 1)]) }}
        </div>
    @elseif ($summary['remaining'] > 0 && $summary['targets']->isNotEmpty())
        <div style="padding: .9rem 1rem; margin-bottom: 1rem; border: 1px solid var(--primary-300); border-radius: .75rem; background: color-mix(in oklab, var(--primary-500) 8%, var(--gray-50)); font-size: .85rem;">
            {{ __('work_context.hours.suggestion', ['hours' => number_format((float) $summary['remaining'], 1)]) }}
        </div>
    @endif

    <form wire:submit="save">
        <x-filament::section :heading="__('work_context.hours.targets_heading')" :description="__('work_context.hours.targets_description')">
            <div style="display: grid; gap: .65rem;">
                @forelse ($summary['targets'] as $target)
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem .9rem; border: 1px solid var(--gray-200); border-radius: .65rem;">
                        <div>
                            <div style="font-weight: 600; font-size: .9rem;">{{ $target->candidateProfile?->name ?? '—' }} · {{ $target->role_title }}</div>
                            <div style="font-size: .76rem; color: var(--gray-500);">{{ $target->company_name }} · {{ $target->status->getLabel() }}</div>
                        </div>
                        <div style="display: flex; align-items: center; gap: .5rem;">
                            <input
                                type="number"
                                min="0"
                                max="80"
                                step="0.5"
                                class="fi-input"
                                style="width: 7rem;"
                                wire:model="allocations.{{ $target->id }}"
                            >
                            <span style="font-size: .8rem; color: var(--gray-500);">{{ __('profile.units.hours_per_week') }}</span>
                        </div>
                    </div>
                @empty
                    <x-filament::empty-state
                        :heading="__('work_context.hours.empty')"
                        :description="__('work_context.hours.empty_description')"
                        icon="heroicon-o-clock"
                    />
                @endforelse
            </div>
        </x-filament::section>

        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('work_context.hours.actions.save') }}
            </x-filament::button>
        </div>
    </form>

    @if ($summary['released']->isNotEmpty())
        <x-filament::section :heading="__('work_context.hours.released_heading')" :description="__('work_context.hours.released_description')">
            <div style="display: grid; gap: .45rem;">
                @foreach ($summary['released'] as $target)
                    <div style="font-size: .82rem; color: var(--gray-600);">{{ $target->role_title }} · {{ $target->company_name }} · {{ $target->status->getLabel() }}</div>
                @endforeach
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
