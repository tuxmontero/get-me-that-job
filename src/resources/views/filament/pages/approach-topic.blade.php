<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section :heading="__('cards.approach.heading')" :description="__('cards.approach.description')">
            <div style="display: grid; gap: 1rem;">
                <div style="display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 1rem;">
                    <div style="display: grid; gap: .4rem;">
                        <span style="font-size: .78rem; font-weight: 650;">{{ __('cards.approach.topic') }}</span>
                        <input class="fi-input" type="text" wire:model="topic" placeholder="{{ __('cards.approach.topic_placeholder') }}">
                    </div>
                    <div style="display: grid; gap: .4rem;">
                        <span style="font-size: .78rem; font-weight: 650;">{{ __('cards.approach.level') }}</span>
                        <select class="fi-input" wire:model="level">
                            <option value="from_scratch">{{ __('cards.approach.levels.from_scratch') }}</option>
                            <option value="some">{{ __('cards.approach.levels.some') }}</option>
                            <option value="interview">{{ __('cards.approach.levels.interview') }}</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: .75rem; flex-wrap: wrap;">
                    <x-filament::button wire:click="generate" icon="heroicon-o-sparkles">
                        {{ __('cards.approach.generate') }}
                    </x-filament::button>
                    @if (! $this->aiAvailable())
                        <span style="font-size: .75rem; color: var(--gray-500);">{{ __('cards.approach.no_ai') }}</span>
                    @endif
                </div>

                <div style="border-top: 1px solid var(--gray-200); padding-top: 1rem; display: grid; gap: .6rem;">
                    <div style="font-size: .78rem; font-weight: 650;">{{ __('cards.approach.seed') }}</div>
                    <div style="display: flex; gap: .75rem; align-items: end; flex-wrap: wrap;">
                        <select class="fi-input" wire:model="seedKey" style="min-width: 16rem;">
                            @foreach ($this->seedOptions() as $key => $name)
                                <option value="{{ $key }}">{{ $name }}</option>
                            @endforeach
                        </select>
                        <x-filament::button color="gray" wire:click="createFromSeed" icon="heroicon-o-plus">
                            {{ __('cards.approach.create_seed') }}
                        </x-filament::button>
                    </div>
                </div>
            </div>
        </x-filament::section>

        @if ($this->recentDecks() !== [])
            <x-filament::section :heading="__('cards.approach.recent')">
                <div style="display: grid; gap: .45rem;">
                    @foreach ($this->recentDecks() as $deck)
                        <div style="display: flex; justify-content: space-between; gap: .75rem; font-size: .8rem; padding: .45rem .6rem; border: 1px solid var(--gray-200); border-radius: .45rem;">
                            <span>{{ $deck->name }}</span>
                            <span style="color: var(--gray-500);">{{ $deck->source }}</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
