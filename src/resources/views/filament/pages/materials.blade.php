<x-filament-panels::page>
    <div style="display: grid; gap: 1rem;">
        <x-filament::section :heading="__('materials.generate')" :description="__('materials.generate_description')">
            <div style="display: flex; gap: .75rem; align-items: end; flex-wrap: wrap;">
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('materials.fields.target') }}</span>
                    <select class="fi-input" wire:model="targetId" style="min-width: 18rem;">
                        <option value="">{{ __('materials.fields.choose') }}</option>
                        @foreach ($this->targets() as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('materials.fields.type') }}</span>
                    <select class="fi-input" wire:model="type">
                        @foreach ($this->types() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label style="display: grid; gap: .3rem; font-size: .78rem;">
                    <span>{{ __('materials.fields.language') }}</span>
                    <select class="fi-input" wire:model="locale">
                        <option value="es">ES</option>
                        <option value="en">EN</option>
                    </select>
                </label>
                <x-filament::button wire:click="generate" icon="heroicon-o-sparkles">
                    {{ __('materials.actions.generate') }}
                </x-filament::button>
                @if ($materialId)
                    <x-filament::button color="gray" wire:click="download" icon="heroicon-o-arrow-down-tray">
                        {{ __('materials.actions.markdown') }}
                    </x-filament::button>
                    <x-filament::button color="gray" wire:click="downloadPdf" icon="heroicon-o-document-arrow-down">
                        {{ __('materials.actions.pdf') }}
                    </x-filament::button>
                @endif
            </div>
        </x-filament::section>

        @if ($previewContent !== null)
            <x-filament::section :heading="__('materials.preview')">
                @if ($coverage !== null)
                    <div style="display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: .75rem; margin-bottom: 1rem;">
                        @foreach (['percent' => __('materials.coverage.weighted'), 'requirement_percent' => __('materials.coverage.requirements'), 'must_have_percent' => __('materials.coverage.must_have')] as $key => $label)
                            <div style="padding: .7rem .9rem; border: 1px solid var(--gray-200); border-radius: .6rem; background: var(--gray-50);">
                                <span style="display: block; font-size: .7rem; color: var(--gray-500);">{{ $label }}</span>
                                <span style="font-size: 1rem; font-weight: 650;">{{ number_format((float) ($coverage[$key] ?? 0), 1) }} %</span>
                            </div>
                        @endforeach
                    </div>

                    @if (($coverage['missing'] ?? []) !== [])
                        <div style="margin-bottom: 1rem; font-size: .78rem;">
                            <div style="font-weight: 650; margin-bottom: .3rem;">{{ __('materials.coverage.missing') }}</div>
                            <ul style="margin: 0; padding-left: 1.1rem;">
                                @foreach ($coverage['missing'] as $item)
                                    <li style="margin-bottom: .2rem;">{{ $item['requirement'] }} — <span style="color: var(--gray-500);">{{ $item['suggestion'] }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif

                @if ($diff !== null)
                    <div style="display: flex; gap: 1rem; font-size: .75rem; margin-bottom: .8rem;">
                        <span style="color: var(--success-600);">+ {{ count($diff['added']) }} {{ __('materials.diff.added') }}</span>
                        <span style="color: var(--danger-600);">- {{ count($diff['removed']) }} {{ __('materials.diff.removed') }}</span>
                    </div>
                @endif

                <pre style="white-space: pre-wrap; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .78rem; line-height: 1.55; margin: 0;">{{ $previewContent }}</pre>
            </x-filament::section>
        @endif

        <x-filament::section :heading="__('materials.history')">
            @forelse ($this->history() as $material)
                <div style="display: flex; justify-content: space-between; gap: .75rem; align-items: center; padding: .45rem .6rem; border-bottom: 1px solid var(--gray-200); font-size: .78rem;">
                    <span>{{ $material->type->getLabel() }} · {{ strtoupper($material->language) }} · v{{ $material->version }}</span>
                    <x-filament::button size="xs" color="gray" wire:click="show({{ $material->id }})">
                        {{ __('materials.actions.view') }}
                    </x-filament::button>
                </div>
            @empty
                <div style="font-size: .78rem; color: var(--gray-500);">{{ __('materials.empty') }}</div>
            @endforelse
        </x-filament::section>
    </div>
</x-filament-panels::page>
