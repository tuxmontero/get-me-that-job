<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section :heading="__('portability.export.heading')" :description="__('portability.export.description')">
            <div style="display: flex; gap: .75rem; align-items: end; flex-wrap: wrap;">
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('portability.fields.target') }}</span>
                    <select class="fi-input" wire:model="targetId" style="min-width: 18rem;">
                        <option value="">{{ __('portability.fields.choose') }}</option>
                        @foreach ($this->targets() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <x-filament::button wire:click="exportTarget" icon="heroicon-o-arrow-down-tray">
                    {{ __('portability.export.target') }}
                </x-filament::button>
                <x-filament::button color="gray" wire:click="exportFirst90" icon="heroicon-o-arrow-right-circle">
                    {{ __('portability.export.first90') }}
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('portability.import.heading')" :description="__('portability.import.description')">
            <div style="display: grid; gap: .75rem;">
                <input class="fi-input" type="file" wire:model="upload" accept=".json,application/json">
                @error('upload') <span style="font-size: .75rem; color: var(--danger-600);">{{ $message }}</span> @enderror
                <div>
                    <x-filament::button wire:click="importTarget" icon="heroicon-o-arrow-up-tray">
                        {{ __('portability.import.action') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('portability.docs.heading')" :description="__('portability.docs.description')">
            <div style="font-size: .8rem; color: var(--gray-600);">
                {{ __('portability.docs.body') }}
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
