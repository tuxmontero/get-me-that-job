<x-filament-panels::page>
    @php
        $columns = $this->columns();
        $summary = $this->summary();
        $suggestions = $this->suggestions();
    @endphp

    <div style="display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: .75rem; margin-bottom: 1rem;">
        @foreach (['total' => __('applications.pipeline.total'), 'active' => __('applications.pipeline.active'), 'interviews' => __('applications.pipeline.interviews')] as $key => $label)
            <div style="padding: .8rem 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                <span style="display: block; font-size: .7rem; color: var(--gray-500);">{{ $label }}</span>
                <span style="font-size: 1.1rem; font-weight: 650;">{{ $summary[$key] }}</span>
            </div>
        @endforeach
    </div>

    @if ($suggestions !== [])
        <x-filament::section :heading="__('applications.pipeline.follow_ups')" :description="__('applications.pipeline.follow_ups_description')">
            <div style="display: grid; gap: .6rem;">
                @foreach ($suggestions as $suggestion)
                    <div style="padding: .7rem .8rem; border: 1px solid var(--warning-300); border-radius: .6rem; background: color-mix(in oklab, var(--warning-500) 8%, var(--gray-50));">
                        <div style="display: flex; justify-content: space-between; gap: .75rem; align-items: center; flex-wrap: wrap;">
                            <div style="font-size: .82rem;">
                                <strong>{{ $suggestion['target'] }}</strong> · {{ $suggestion['role'] }}
                                <span style="color: var(--gray-500);">· {{ __('applications.pipeline.days', ['days' => $suggestion['days']]) }}</span>
                            </div>
                            <x-filament::button size="xs" color="gray" wire:click="markSent('{{ $suggestion['kind'] }}', {{ $suggestion['application_id'] }}, {{ $suggestion['round_id'] ?? 'null' }})">
                                {{ __('applications.pipeline.mark_sent') }}
                            </x-filament::button>
                        </div>
                        <details style="margin-top: .5rem;">
                            <summary style="font-size: .78rem; cursor: pointer;">{{ $suggestion['subject'] }}</summary>
                            <pre style="white-space: pre-wrap; font-family: inherit; font-size: .78rem; margin: .5rem 0 0;">{{ $suggestion['body'] }}</pre>
                        </details>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif

    <div style="display: flex; gap: .75rem; overflow-x: auto; padding-bottom: .5rem;">
        @foreach ($columns as $status => $column)
            <div style="min-width: 15rem; flex: 1; background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: .75rem; padding: .6rem;">
                <div style="display: flex; justify-content: space-between; font-size: .78rem; font-weight: 650; margin-bottom: .5rem;">
                    <span>{{ $column['label'] }}</span>
                    <span style="color: var(--gray-500);">{{ $column['applications']->count() }}</span>
                </div>
                <div style="display: grid; gap: .5rem;">
                    @foreach ($column['applications'] as $application)
                        <div style="background: white; border: 1px solid var(--gray-200); border-radius: .5rem; padding: .55rem .6rem; font-size: .78rem;">
                            <div style="font-weight: 650;">{{ $application->target?->company_name }}</div>
                            <div style="color: var(--gray-600);">{{ $application->target?->role_title }}</div>
                            <div style="margin-top: .35rem; color: var(--gray-500); font-size: .72rem;">
                                {{ __('applications.pipeline.rounds', ['count' => $application->rounds->count()]) }}
                                @if ($application->applied_on)
                                    · {{ $application->applied_on->toFormattedDateString() }}
                                @endif
                            </div>
                            <select class="fi-input" style="margin-top: .45rem; font-size: .72rem; height: 1.9rem;" wire:change="move({{ $application->id }}, $event.target.value)">
                                @foreach (\App\Enums\ApplicationStatus::cases() as $option)
                                    <option value="{{ $option->value }}" @selected($option->value === $status)>{{ $option->getLabel() }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
