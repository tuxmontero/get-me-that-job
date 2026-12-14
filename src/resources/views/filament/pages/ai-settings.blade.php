<x-filament-panels::page>
    <form wire:submit="save">
        @if (! $this->hasApiKey())
            <div style="padding: .9rem 1rem; margin-bottom: 1rem; border: 1px solid var(--warning-300); border-radius: .75rem; background: color-mix(in oklab, var(--warning-500) 10%, var(--gray-50)); font-size: .85rem;">
                {{ __('ai.settings.no_key_banner') }}
            </div>
        @endif

        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; margin-top: 1rem; flex-wrap: wrap;">
            <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
                <x-filament::button type="button" color="gray" icon="heroicon-o-signal" wire:click="testConnection">
                    {{ __('ai.settings.actions.test') }}
                </x-filament::button>
                <x-filament::button tag="a" color="gray" icon="heroicon-o-chart-bar" :href="\App\Filament\Pages\AiUsage::getUrl()">
                    {{ __('ai.settings.actions.usage') }}
                </x-filament::button>
            </div>

            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('ai.settings.actions.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
