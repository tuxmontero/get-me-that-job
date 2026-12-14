<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section :heading="__('cards.tools.export')" :description="__('cards.tools.export_description')">
            <div style="display: flex; gap: .75rem; align-items: end; flex-wrap: wrap;">
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('cards.fields.deck') }}</span>
                    <select class="fi-input" wire:model="deckId" style="min-width: 16rem;">
                        <option value="">{{ __('cards.tools.choose') }}</option>
                        @foreach ($this->decks() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <x-filament::button wire:click="export" icon="heroicon-o-arrow-down-tray">
                    {{ __('cards.tools.export_tsv') }}
                </x-filament::button>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('cards.tools.anki')" :description="__('cards.tools.anki_description')">
            <div style="display: grid; gap: .75rem;">
                <input class="fi-input" type="file" wire:model="upload" accept=".apkg,.colpkg,.zip">
                @error('upload') <span style="font-size: .75rem; color: var(--danger-600);">{{ $message }}</span> @enderror
                <div>
                    <x-filament::button wire:click="importAnki" icon="heroicon-o-arrow-up-tray">
                        {{ __('cards.tools.import_anki') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('cards.tools.import')" :description="__('cards.tools.import_description')">
            <div style="display: grid; gap: .8rem;">
                <div style="display: flex; gap: .75rem; flex-wrap: wrap;">
                    <label style="display: grid; gap: .3rem; font-size: .78rem;">
                        <span>{{ __('cards.fields.deck') }}</span>
                        <select class="fi-input" wire:model="deckId" style="min-width: 16rem;">
                            <option value="">{{ __('cards.tools.choose') }}</option>
                            @foreach ($this->decks() as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label style="display: grid; gap: .3rem; font-size: .78rem;">
                        <span>{{ __('cards.tools.format') }}</span>
                        <select class="fi-input" wire:model="format">
                            @foreach (['auto', 'tsv', 'csv', 'json', 'yaml', 'markdown'] as $value)
                                <option value="{{ $value }}">{{ strtoupper($value) }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @if (in_array($format, ['tsv', 'csv', 'auto'], true))
                    <div style="display: flex; gap: .75rem; flex-wrap: wrap;">
                        @foreach (['front', 'back', 'tags'] as $field)
                            <label style="display: grid; gap: .3rem; font-size: .78rem;">
                                <span>{{ __('cards.tools.mapping_'.$field) }}</span>
                                <input class="fi-input" type="number" min="0" wire:model="mapping.{{ $field }}" style="width: 6rem;">
                            </label>
                        @endforeach
                    </div>
                @endif

                <textarea class="fi-input" rows="8" wire:model="paste" placeholder="{{ __('cards.tools.paste_placeholder') }}"></textarea>
                <div style="display: flex; gap: .75rem; flex-wrap: wrap;">
                    <x-filament::button color="gray" wire:click="previewImport" icon="heroicon-o-eye">
                        {{ __('cards.tools.preview') }}
                    </x-filament::button>
                    <x-filament::button wire:click="confirmImport" icon="heroicon-o-check">
                        {{ __('cards.tools.confirm_import') }}
                    </x-filament::button>
                </div>

                @if ($preview !== null)
                    <div style="font-size: .8rem; color: var(--gray-600);">
                        {{ __('cards.tools.preview_count', ['count' => count($preview['rows'])]) }}
                        @if ($preview['errors'] !== [])
                            · {{ __('cards.tools.preview_errors', ['count' => count($preview['errors'])]) }}
                        @endif
                    </div>
                    <div style="overflow: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: .78rem;">
                            <thead>
                                <tr>
                                    @foreach (['front', 'back', 'tags'] as $field)
                                        <th style="text-align: left; padding: .35rem .5rem; border-bottom: 1px solid var(--gray-200);">{{ __('cards.tools.mapping_'.$field) }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($preview['rows'] as $row)
                                    <tr>
                                        <td style="padding: .35rem .5rem; border-bottom: 1px solid var(--gray-100);">{{ \Illuminate\Support\Str::limit((string) ($row['front'] ?? ''), 80) }}</td>
                                        <td style="padding: .35rem .5rem; border-bottom: 1px solid var(--gray-100);">{{ \Illuminate\Support\Str::limit((string) ($row['back'] ?? ''), 80) }}</td>
                                        <td style="padding: .35rem .5rem; border-bottom: 1px solid var(--gray-100);">{{ is_array($row['tags'] ?? null) ? implode(' ', $row['tags']) : (string) ($row['tags'] ?? '') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
