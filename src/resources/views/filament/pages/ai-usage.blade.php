<x-filament-panels::page>
    <div wire:poll.5s>
        @php
            $budget = $this->budgetStatus();
            $byTask = $this->spendByTask();
            $byModel = $this->spendByModel();
            $byTarget = $this->spendByTarget();
            $runs = $this->runs();
            $colors = $this->statusColors();
        @endphp

        @if (! $this->isConfigured())
            <div style="padding: .9rem 1rem; margin-bottom: 1rem; border: 1px solid var(--warning-300); border-radius: .75rem; background: color-mix(in oklab, var(--warning-500) 10%, var(--gray-50)); font-size: .85rem;">
                {{ __('ai.usage.no_key') }}
                <a href="{{ \App\Filament\Pages\AiSettings::getUrl() }}" style="text-decoration: underline;">{{ __('ai.usage.configure') }}</a>
            </div>
        @endif

        <style>
            .gmtj-ai-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .75rem; margin-bottom: 1rem; }
            .gmtj-ai-stat { padding: .85rem 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50); }
            .gmtj-ai-label { display: block; font-size: .72rem; color: var(--gray-500); margin-bottom: .2rem; }
            .gmtj-ai-value { font-size: 1.05rem; font-weight: 650; }
            .gmtj-ai-table { width: 100%; border-collapse: collapse; font-size: .8rem; }
            .gmtj-ai-table th, .gmtj-ai-table td { text-align: left; padding: .5rem .55rem; border-bottom: 1px solid var(--gray-200); vertical-align: top; }
            .gmtj-ai-table th { color: var(--gray-500); font-size: .7rem; text-transform: uppercase; letter-spacing: .03em; }
            .gmtj-ai-bar { height: .55rem; border-radius: 999px; background: var(--gray-200); overflow: hidden; }
            .gmtj-ai-bar > span { display: block; height: 100%; background: var(--primary-500); }
            .gmtj-ai-error { color: var(--danger-600); font-size: .74rem; word-break: break-word; }
            .dark .gmtj-ai-stat { background: var(--gray-900); border-color: var(--gray-700); }
            @media (max-width: 900px) { .gmtj-ai-grid { grid-template-columns: repeat(2, minmax(0,1fr)); } }
        </style>

        <div class="gmtj-ai-grid">
            <div class="gmtj-ai-stat">
                <span class="gmtj-ai-label">{{ __('ai.usage.stats.month_spend') }}</span>
                <span class="gmtj-ai-value">{{ number_format((float) $budget['monthly_spend'], 4) }} $</span>
            </div>
            <div class="gmtj-ai-stat">
                <span class="gmtj-ai-label">{{ __('ai.usage.stats.month_limit') }}</span>
                <span class="gmtj-ai-value">{{ $budget['monthly_limit'] !== null ? number_format((float) $budget['monthly_limit'], 2).' $' : __('ai.usage.unlimited') }}</span>
            </div>
            <div class="gmtj-ai-stat">
                <span class="gmtj-ai-label">{{ __('ai.usage.stats.remaining') }}</span>
                <span class="gmtj-ai-value">{{ $budget['monthly_remaining'] !== null ? number_format((float) $budget['monthly_remaining'], 2).' $' : '—' }}</span>
            </div>
            <div class="gmtj-ai-stat">
                <span class="gmtj-ai-label">{{ __('ai.usage.stats.runs') }}</span>
                <span class="gmtj-ai-value">{{ $runs->count() }}</span>
            </div>
        </div>

        @if ($budget['monthly_ratio'] !== null)
            <div style="margin-bottom: 1rem;">
                <div style="display: flex; justify-content: space-between; font-size: .75rem; color: var(--gray-500); margin-bottom: .25rem;">
                    <span>{{ __('ai.usage.budget_used', ['percent' => number_format((float) $budget['monthly_ratio'] * 100, 1)]) }}</span>
                    @if ($budget['warning'])
                        <span style="color: var(--warning-600);">{{ __('ai.usage.budget_warning') }}</span>
                    @endif
                </div>
                <div class="gmtj-ai-bar"><span style="width: {{ min(100, max(0, (float) $budget['monthly_ratio'] * 100)) }}%;"></span></div>
            </div>
        @endif

        <div style="display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 1rem; margin-bottom: 1rem;">
            <x-filament::section :heading="__('ai.usage.by_task')">
                @forelse ($byTask as $task => $amount)
                    <div style="display: flex; justify-content: space-between; gap: .5rem; font-size: .8rem; padding: .3rem 0; border-bottom: 1px solid var(--gray-200);">
                        <span>{{ $task }}</span><span>{{ number_format((float) $amount, 4) }} $</span>
                    </div>
                @empty
                    <div style="font-size: .8rem; color: var(--gray-500);">{{ __('ai.usage.empty') }}</div>
                @endforelse
            </x-filament::section>
            <x-filament::section :heading="__('ai.usage.by_model')">
                @forelse ($byModel as $model => $amount)
                    <div style="display: flex; justify-content: space-between; gap: .5rem; font-size: .8rem; padding: .3rem 0; border-bottom: 1px solid var(--gray-200);">
                        <span style="word-break: break-all;">{{ $model }}</span><span>{{ number_format((float) $amount, 4) }} $</span>
                    </div>
                @empty
                    <div style="font-size: .8rem; color: var(--gray-500);">{{ __('ai.usage.empty') }}</div>
                @endforelse
            </x-filament::section>
            <x-filament::section :heading="__('ai.usage.by_target')">
                @forelse ($byTarget as $target => $amount)
                    <div style="display: flex; justify-content: space-between; gap: .5rem; font-size: .8rem; padding: .3rem 0; border-bottom: 1px solid var(--gray-200);">
                        <span>{{ $target }}</span><span>{{ number_format((float) $amount, 4) }} $</span>
                    </div>
                @empty
                    <div style="font-size: .8rem; color: var(--gray-500);">{{ __('ai.usage.empty') }}</div>
                @endforelse
            </x-filament::section>
        </div>

        <x-filament::section :heading="__('ai.usage.runs_heading')" :description="__('ai.usage.runs_description')">
            @if ($runs->isEmpty())
                <x-filament::empty-state
                    :heading="__('ai.usage.runs_empty')"
                    :description="__('ai.usage.runs_empty_description')"
                    icon="heroicon-o-sparkles"
                />
            @else
                <table class="gmtj-ai-table">
                    <thead>
                        <tr>
                            <th>{{ __('ai.usage.columns.when') }}</th>
                            <th>{{ __('ai.usage.columns.task') }}</th>
                            <th>{{ __('ai.usage.columns.model') }}</th>
                            <th>{{ __('ai.usage.columns.status') }}</th>
                            <th>{{ __('ai.usage.columns.tokens') }}</th>
                            <th>{{ __('ai.usage.columns.cost') }}</th>
                            <th>{{ __('ai.usage.columns.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($runs as $run)
                            <tr>
                                <td>{{ $run->created_at?->format('d/m H:i') }}</td>
                                <td>{{ $run->task }}</td>
                                <td style="word-break: break-all;">{{ $run->model }}</td>
                                <td>
                                    <x-filament::badge :color="$colors[$run->status->value] ?? 'gray'" size="sm">{{ $run->status->getLabel() }}</x-filament::badge>
                                    @if ($run->cached)
                                        <x-filament::badge color="info" size="sm">{{ __('ai.usage.cached') }}</x-filament::badge>
                                    @endif
                                </td>
                                <td>{{ $run->input_tokens + $run->output_tokens }}</td>
                                <td>{{ number_format((float) $run->cost_usd, 4) }} $</td>
                                <td>
                                    @if (in_array($run->status->value, ['queued','running'], true))
                                        <x-filament::button size="xs" color="danger" type="button" wire:click="cancelRun({{ $run->id }})">
                                            {{ __('ai.usage.actions.cancel') }}
                                        </x-filament::button>
                                    @elseif ($run->status->value === 'failed')
                                        <span class="gmtj-ai-error" title="{{ $run->error }}">{{ \Illuminate\Support\Str::limit((string) $run->error, 60) }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
