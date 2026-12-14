<x-filament::section :heading="__('dashboard.topics.heading')" :description="__('dashboard.topics.description')">
    @if ($metrics === null || $metrics['topics'] === [])
        <div style="font-size: .8rem; color: var(--gray-500);">{{ __('dashboard.topics.empty') }}</div>
    @else
        <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
            @foreach ($metrics['topics'] as $topic)
                @php
                    $level = $topic['score'] >= 75 ? 'success' : ($topic['score'] >= 50 ? 'warning' : 'danger');
                @endphp
                <div style="min-width: 9rem; padding: .5rem .6rem; border: 1px solid var(--gray-200); border-radius: .5rem; background: color-mix(in oklab, var(--{{ $level }}-500) 8%, var(--gray-50));">
                    <div style="font-size: .74rem; font-weight: 650;">{{ $topic['topic'] }}</div>
                    <div style="font-size: .7rem; color: var(--gray-500);">{{ __('dashboard.topics.level', ['level' => $topic['level']]) }}</div>
                    <div style="font-size: .95rem; font-weight: 700;">{{ number_format((float) $topic['score'], 1) }} %</div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament::section>
