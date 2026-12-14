<x-filament-panels::page>
    <form wire:submit="create">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        <div style="display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1rem;">
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Pages\Targets::getUrl()">
                {{ __('targets.create.actions.cancel') }}
            </x-filament::button>

            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('targets.create.actions.create') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
