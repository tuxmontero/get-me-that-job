<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section :heading="__('reports.page.generate')" :description="__('reports.page.generate_description')">
            <div style="display: flex; gap: .75rem; align-items: end; flex-wrap: wrap;">
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('reports.fields.target') }}</span>
                    <select class="fi-input" wire:model="targetId" style="min-width: 18rem;">
                        <option value="">{{ __('reports.fields.choose') }}</option>
                        @foreach ($this->targets() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('reports.fields.type') }}</span>
                    <select class="fi-input" wire:model="type">
                        @foreach ($this->types() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('reports.fields.language') }}</span>
                    <select class="fi-input" wire:model="locale">
                        <option value="es">ES</option>
                        <option value="en">EN</option>
                    </select>
                </label>
                <x-filament::button wire:click="generate" icon="heroicon-o-document-plus">
                    {{ __('reports.actions.generate') }}
                </x-filament::button>
                @if ($previewContent !== null)
                    <x-filament::button color="gray" wire:click="download" icon="heroicon-o-arrow-down-tray">
                        {{ __('reports.actions.markdown') }}
                    </x-filament::button>
                    <x-filament::button color="gray" wire:click="downloadPdf" icon="heroicon-o-document-arrow-down">
                        {{ __('reports.actions.pdf') }}
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>

        @if ($previewContent !== null)
            <x-filament::section :heading="$reportTitle ?? __('reports.page.preview')">
                <pre style="white-space: pre-wrap; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; line-height: 1.55; margin: 0;">{{ $previewContent }}</pre>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
