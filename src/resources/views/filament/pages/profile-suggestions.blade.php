<x-filament-panels::page>
    @php $suggestions = $this->suggestions(); @endphp

    @if ($suggestions->isEmpty())
        <x-filament::section>
            <x-filament::empty-state
                :heading="__('ai.suggestions.empty')"
                :description="__('ai.suggestions.empty_description')"
                icon="heroicon-o-sparkles"
            />
            <div style="margin-top: 1rem;">
                <x-filament::button tag="a" :href="\App\Filament\Pages\Profile::getUrl()">
                    {{ __('ai.suggestions.back_to_profile') }}
                </x-filament::button>
            </div>
        </x-filament::section>
    @else
        <div style="display: grid; gap: .85rem;">
            @foreach ($suggestions as $suggestion)
                <div style="padding: 1rem 1.1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                    <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: flex-start;">
                        <div>
                            <x-filament::badge color="{{ $suggestion->kind === 'experience' ? 'info' : 'warning' }}" size="sm">
                                {{ $suggestion->kind === 'experience' ? __('ai.suggestions.kinds.experience') : __('ai.suggestions.kinds.skill') }}
                            </x-filament::badge>
                            <div style="font-weight: 650; font-size: .95rem; margin-top: .4rem;">
                                @if ($suggestion->kind === 'experience')
                                    {{ data_get($suggestion->payload, 'role') }} · {{ data_get($suggestion->payload, 'company') }}
                                @else
                                    {{ data_get($suggestion->payload, 'name') }} · {{ __('ai.suggestions.level', ['level' => data_get($suggestion->payload, 'level', 0)]) }}
                                @endif
                            </div>
                            <div style="font-size: .8rem; color: var(--gray-600); margin-top: .3rem;">
                                @if ($suggestion->kind === 'experience')
                                    {{ data_get($suggestion->payload, 'start_date') }} → {{ data_get($suggestion->payload, 'end_date') }}
                                    <div class="gmtj-pre" style="white-space: pre-wrap; margin-top: .35rem;">{{ data_get($suggestion->payload, 'description') }}</div>
                                @else
                                    {{ data_get($suggestion->payload, 'evidence') }}
                                @endif
                            </div>
                        </div>
                        <div style="display: flex; gap: .5rem; flex-wrap: wrap; justify-content: flex-end;">
                            <x-filament::button size="sm" color="success" type="button" wire:click="accept({{ $suggestion->id }})">
                                {{ __('ai.suggestions.actions.accept') }}
                            </x-filament::button>
                            <x-filament::button size="sm" color="gray" type="button" wire:click="discard({{ $suggestion->id }})">
                                {{ __('ai.suggestions.actions.discard') }}
                            </x-filament::button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>
