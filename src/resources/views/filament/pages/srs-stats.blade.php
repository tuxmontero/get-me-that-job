<x-filament-panels::page>
    @php $stats = $this->overview(); @endphp

    <div style="display: grid; grid-template-columns: repeat(5, minmax(0,1fr)); gap: .75rem; margin-bottom: 1rem;">
        @foreach ([
            'due' => __('cards.stats.due'),
            'reviewed_today' => __('cards.stats.reviewed_today'),
            'retention_7d' => __('cards.stats.retention'),
            'average_retrievability' => __('cards.stats.retrievability'),
            'time_today_minutes' => __('cards.stats.time'),
        ] as $key => $label)
            <div style="padding: .8rem 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                <span style="display: block; font-size: .7rem; color: var(--gray-500);">{{ $label }}</span>
                <span style="font-size: 1rem; font-weight: 650;">
                    @if ($key === 'retention_7d' && $stats[$key] !== null)
                        {{ number_format((float) $stats[$key], 1) }} %
                    @elseif ($key === 'average_retrievability' && $stats[$key] !== null)
                        {{ number_format((float) $stats[$key] * 100, 1) }} %
                    @elseif ($key === 'time_today_minutes')
                        {{ number_format((float) ($stats[$key] ?? 0), 1) }} min
                    @else
                        {{ $stats[$key] ?? 0 }}
                    @endif
                </span>
            </div>
        @endforeach
    </div>

    <x-filament::section :heading="__('cards.stats.heatmap')" :description="__('cards.stats.heatmap_description')">
        <div style="display: grid; grid-template-columns: repeat(20, minmax(0,1fr)); gap: .25rem;">
            @foreach (($stats['heatmap'] ?? []) as $date => $count)
                @php $level = $count === 0 ? 0 : min(4, (int) ceil($count / 10)); @endphp
                <div title="{{ $date }}: {{ $count }}" style="aspect-ratio: 1; border-radius: .2rem; background: @if($level===0) var(--gray-200) @elseif($level===1) color-mix(in oklab, var(--primary-500) 25%, var(--gray-100)) @elseif($level===2) color-mix(in oklab, var(--primary-500) 45%, var(--gray-100)) @elseif($level===3) color-mix(in oklab, var(--primary-500) 70%, var(--gray-100)) @else var(--primary-500) @endif;"></div>
            @endforeach
        </div>
    </x-filament::section>

    <div style="display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 1rem;">
        <x-filament::section :heading="__('cards.stats.states')">
            @foreach (($stats['states'] ?? []) as $state => $count)
                <div style="display: flex; justify-content: space-between; font-size: .82rem; padding: .35rem 0; border-bottom: 1px solid var(--gray-200);">
                    <span>{{ $state }}</span><span>{{ $count }}</span>
                </div>
            @endforeach
        </x-filament::section>

        <x-filament::section :heading="__('cards.stats.forecast')">
            <div style="display: flex; align-items: flex-end; gap: .25rem; height: 9rem;">
                @php $max = max(1, max(($stats['forecast'] ?? [0]))); @endphp
                @foreach (($stats['forecast'] ?? []) as $date => $count)
                    <div title="{{ $date }}: {{ $count }}" style="flex: 1; height: {{ max(2, ($count / $max) * 100) }}%; background: var(--primary-400); border-radius: .15rem .15rem 0 0;"></div>
                @endforeach
            </div>
        </x-filament::section>
    </div>

    <x-filament::section :heading="__('cards.stats.parameters')" :description="__('cards.stats.parameters_description')">
        <div style="display: grid; gap: .6rem;">
            <div>
                <x-filament::button color="gray" wire:click="importParameters" icon="heroicon-o-arrow-down-tray">
                    {{ __('cards.stats.import_parameters') }}
                </x-filament::button>
            </div>

            @forelse ($this->parameterSets() as $set)
                <div style="display: flex; justify-content: space-between; gap: .75rem; align-items: center; padding: .55rem .7rem; border: 1px solid var(--gray-200); border-radius: .5rem; font-size: .78rem;">
                    <span>
                        #{{ $set->id }} · {{ $set->source }} · {{ $set->reviews_used }} {{ __('cards.stats.reviews') }}
                        @if ($set->log_loss_after !== null)
                            · log-loss {{ number_format((float) $set->log_loss_after, 4) }}
                        @endif
                    </span>
                    <span style="display: flex; gap: .5rem; align-items: center;">
                        @if ($set->active)
                            <span style="color: var(--success-600); font-weight: 650;">{{ __('cards.stats.active') }}</span>
                        @else
                            <x-filament::button size="xs" color="gray" wire:click="activate({{ $set->id }})">
                                {{ __('cards.stats.activate') }}
                            </x-filament::button>
                        @endif
                    </span>
                </div>
            @empty
                <div style="font-size: .78rem; color: var(--gray-500);">{{ __('cards.stats.no_parameters') }}</div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-panels::page>
