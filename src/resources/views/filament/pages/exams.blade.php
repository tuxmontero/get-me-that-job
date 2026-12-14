<x-filament-panels::page>
    <form wire:submit="startExam">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        <div style="display: flex; justify-content: flex-end; margin-top: 1rem;">
            <x-filament::button type="submit" icon="heroicon-o-play">
                {{ __('bank.exam.actions.start') }}
            </x-filament::button>
        </div>
    </form>

    <x-filament::section :heading="__('bank.exam.history')" :description="__('bank.exam.history_description')">
        @forelse ($this->sessions() as $session)
            <div style="display: flex; justify-content: space-between; gap: 1rem; padding: .65rem 0; border-bottom: 1px solid var(--gray-200); font-size: .82rem;">
                <div>
                    <span style="font-weight: 600;">{{ $session->mode->getLabel() }}</span>
                    · {{ $session->finished_at ? __('bank.exam.finished') : __('bank.exam.in_progress') }}
                    @if ($session->score !== null)
                        · {{ number_format($session->score, 1) }} %
                    @endif
                </div>
                <div>
                    @if ($session->finished_at === null)
                        <x-filament::button size="xs" tag="a" :href="\App\Filament\Pages\TakeExam::getUrl(['session' => $session->id])">
                            {{ __('bank.exam.actions.continue') }}
                        </x-filament::button>
                    @else
                        <span style="color: var(--gray-500);">{{ $session->finished_at->format('d/m H:i') }}</span>
                    @endif
                </div>
            </div>
        @empty
            <div style="font-size: .82rem; color: var(--gray-500);">{{ __('bank.exam.no_history') }}</div>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
