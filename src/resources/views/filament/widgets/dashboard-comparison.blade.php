<div style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 1rem;">
    <x-filament::section :heading="__('dashboard.targets.heading')" :description="__('dashboard.targets.description')">
        @if ($metrics === null)
            <div style="font-size: .8rem; color: var(--gray-500);">{{ __('dashboard.no_target_description') }}</div>
        @else
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: .78rem;">
                    <thead>
                        <tr>
                            <th style="text-align: left; padding: .35rem .45rem; border-bottom: 1px solid var(--gray-200);">{{ __('dashboard.targets.company') }}</th>
                            <th style="text-align: left; padding: .35rem .45rem; border-bottom: 1px solid var(--gray-200);">{{ __('dashboard.targets.status') }}</th>
                            <th style="text-align: right; padding: .35rem .45rem; border-bottom: 1px solid var(--gray-200);">{{ __('dashboard.targets.readiness') }}</th>
                            <th style="text-align: right; padding: .35rem .45rem; border-bottom: 1px solid var(--gray-200);">{{ __('dashboard.targets.active') }}</th>
                            <th style="text-align: left; padding: .35rem .45rem; border-bottom: 1px solid var(--gray-200);">{{ __('dashboard.targets.ready') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($metrics['targets'] as $target)
                            <tr style="{{ $target['current'] ? 'font-weight: 650;' : '' }}">
                                <td style="padding: .35rem .45rem; border-bottom: 1px solid var(--gray-100);">{{ $target['company'] }}</td>
                                <td style="padding: .35rem .45rem; border-bottom: 1px solid var(--gray-100);">{{ $target['status'] }}</td>
                                <td style="padding: .35rem .45rem; border-bottom: 1px solid var(--gray-100); text-align: right;">{{ number_format((float) $target['readiness'], 1) }} %</td>
                                <td style="padding: .35rem .45rem; border-bottom: 1px solid var(--gray-100); text-align: right;">{{ $target['active_applications'] }}</td>
                                <td style="padding: .35rem .45rem; border-bottom: 1px solid var(--gray-100);">{{ $target['ready_date'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>

    @if ($metrics !== null)
        <div style="display: grid; gap: 1rem;">
            <x-filament::section :heading="__('dashboard.ai.heading')">
                <div style="font-size: .82rem;">
                    <div style="display: flex; justify-content: space-between;">
                        <span>{{ __('dashboard.ai.spent', ['spent' => number_format((float) $metrics['ai']['spent'], 2), 'budget' => number_format((float) $metrics['ai']['budget'], 2)]) }}</span>
                        <strong>{{ number_format((float) $metrics['ai']['percent'], 1) }} %</strong>
                    </div>
                    <div style="height: .4rem; margin-top: .45rem; border-radius: 999px; background: var(--gray-200); overflow: hidden;">
                        <div style="height: 100%; width: {{ max(0, min(100, (float) $metrics['ai']['percent'])) }}%; background: var(--warning-500);"></div>
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section :heading="__('dashboard.pending.heading')" :description="__('dashboard.pending.description')">
                @forelse ($metrics['pending'] as $pending)
                    <div style="font-size: .76rem; padding: .3rem 0; border-bottom: 1px solid var(--gray-100);">{{ $pending['label'] }}</div>
                @empty
                    <div style="font-size: .76rem; color: var(--gray-500);">{{ __('dashboard.pending.empty') }}</div>
                @endforelse
            </x-filament::section>
        </div>
    @endif
</div>
