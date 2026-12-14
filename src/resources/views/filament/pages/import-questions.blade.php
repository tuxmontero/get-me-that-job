<x-filament-panels::page>
    <form wire:submit="preview">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        <div style="display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1rem;">
            <x-filament::button type="submit" icon="heroicon-o-eye">
                {{ __('bank.import.actions.preview') }}
            </x-filament::button>
            <x-filament::button type="button" icon="heroicon-o-arrow-down-tray" wire:click="import">
                {{ __('bank.import.actions.import') }}
            </x-filament::button>
        </div>
    </form>

    @if ($previewItems !== [])
        <x-filament::section :heading="__('bank.import.preview_heading')" :description="__('bank.import.preview_description', ['count' => count($previewItems)])">
            <div style="display: grid; gap: .55rem;">
                @foreach (array_slice($previewItems, 0, 10) as $item)
                    <div style="padding: .6rem .75rem; border: 1px solid var(--gray-200); border-radius: .55rem; font-size: .8rem;">
                        <div style="font-weight: 600;">{{ $item['prompt'] ?? '—' }}</div>
                        <div style="color: var(--gray-500);">{{ $item['topic'] ?? '—' }} · {{ $item['difficulty'] ?? '—' }} · {{ $item['language'] ?? '—' }}</div>
                    </div>
                @endforeach
            </div>
            @if ($previewDuplicates !== [])
                <div style="margin-top: .7rem; font-size: .78rem; color: var(--warning-600);">{{ __('bank.import.duplicates', ['count' => count($previewDuplicates)]) }}</div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
