<x-filament::section :heading="__('dashboard.indicators.heading')" :description="__('dashboard.indicators.description')">
    @if ($metrics === null)
        <div style="font-size: .82rem; color: var(--gray-500);">{{ __('dashboard.no_target_description') }}</div>
    @else
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: .65rem;">
            @foreach ($metrics['indicators'] as $indicator)
                <div style="padding: .7rem .8rem; border: 1px solid var(--gray-200); border-radius: .65rem; background: var(--gray-50);">
                    <div style="display: flex; justify-content: space-between; gap: .5rem; font-size: .72rem; color: var(--gray-500);">
                        <span>{{ $indicator['label'] }}</span>
                        <strong style="color: var(--gray-700);">{{ number_format((float) $indicator['percent'], 1) }} %</strong>
                    </div>
                    <div style="height: .4rem; margin-top: .45rem; border-radius: 999px; background: var(--gray-200); overflow: hidden;">
                        <div style="height: 100%; width: {{ max(0, min(100, (float) $indicator['percent'])) }}%; background: var(--primary-500);"></div>
                    </div>
                    <div style="margin-top: .35rem; font-size: .68rem; color: var(--gray-500);">
                        @if (isset($indicator['detail']['total_percent']))
                            {{ __('dashboard.indicators.total_hours', ['percent' => $indicator['detail']['total_percent']]) }}
                        @elseif (isset($indicator['detail']['done']) && isset($indicator['detail']['due']))
                            {{ __('dashboard.indicators.due_detail', ['done' => $indicator['detail']['done'], 'due' => $indicator['detail']['due']]) }}
                        @elseif (array_key_exists('trend', $indicator['detail']))
                            {{ __('dashboard.indicators.trend', ['trend' => $indicator['detail']['trend']]) }}
                        @elseif (isset($indicator['detail']['due']))
                            {{ __('dashboard.indicators.srs_detail', ['due' => $indicator['detail']['due'] ?? 0, 'reviewed' => $indicator['detail']['reviewed_today'] ?? 0]) }}
                        @else
                            {{ $indicator['value'] }}
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament::section>
