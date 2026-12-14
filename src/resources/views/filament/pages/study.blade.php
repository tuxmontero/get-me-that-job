<x-filament-panels::page>
    @php
        $question = $this->currentQuestion();
        $dueCount = $this->getDueCount();
    @endphp

    <div
        x-data
        @keydown.window.space.prevent="$wire.reveal()"
        @keydown.window="if (['1','2','3','4'].includes($event.key) && $wire.showAnswer) $wire.rate({1:'again',2:'hard',3:'good',4:'easy'}[$event.key])"
    >
        @if ($question === null)
            <x-filament::section>
                <x-filament::empty-state
                    :heading="__('bank.study.empty')"
                    :description="__('bank.study.empty_description', ['count' => $dueCount])"
                    icon="heroicon-o-academic-cap"
                />
                <div style="display: flex; gap: .5rem; margin-top: 1rem; flex-wrap: wrap;">
                    <x-filament::button wire:click="startPractice" icon="heroicon-o-plus">
                        {{ __('bank.study.start_practice') }}
                    </x-filament::button>
                    <x-filament::button tag="a" color="gray" :href="\App\Filament\Resources\BankQuestions\BankQuestionResource::getUrl()">
                        {{ __('bank.study.browse_bank') }}
                    </x-filament::button>
                </div>
            </x-filament::section>
        @else
            <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: center; margin-bottom: .75rem; font-size: .8rem; color: var(--gray-500);">
                <span>{{ __('bank.study.due_count', ['count' => $dueCount]) }}</span>
                <span>{{ __('bank.study.reviewed', ['count' => $reviewed]) }}</span>
            </div>

            <x-filament::section>
                <div style="display: grid; gap: 1.15rem;">
                    <div style="font-size: .75rem; color: var(--gray-500);">
                        {{ $question->topics->first()?->name['es'] ?? '' }}
                        · {{ $question->difficulty->getLabel() }}
                        · {{ strtoupper($question->language) }}
                    </div>
                    <div style="font-size: 1.35rem; font-weight: 650; line-height: 1.4;">{{ $question->prompt }}</div>

                    @if ($showAnswer)
                        <div style="padding: 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                            <div style="font-size: .8rem; font-weight: 650; margin-bottom: .35rem;">{{ __('bank.study.answer') }}</div>
                            <div class="fi-prose" style="white-space: pre-wrap; font-size: .9rem;">{{ $question->reference_answer ?? '—' }}</div>
                            @if ($question->explanation)
                                <div style="margin-top: .7rem; font-size: .8rem; color: var(--gray-600);">{{ $question->explanation }}</div>
                            @endif
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .5rem;">
                            @foreach (['again' => '1', 'hard' => '2', 'good' => '3', 'easy' => '4'] as $rating => $key)
                                <x-filament::button
                                    type="button"
                                    color="{{ $rating === 'again' ? 'danger' : ($rating === 'hard' ? 'warning' : ($rating === 'good' ? 'success' : 'info')) }}"
                                    wire:click="rate('{{ $rating }}')"
                                >
                                    {{ __('enums.review_rating.'.$rating) }} ({{ $key }})
                                </x-filament::button>
                            @endforeach
                        </div>
                        @if ($lastInterval)
                            <div style="font-size: .75rem; color: var(--gray-500);">{{ __('bank.study.next_due', ['when' => $lastInterval]) }}</div>
                        @endif
                    @else
                        <div>
                            <x-filament::button wire:click="reveal" icon="heroicon-o-eye">
                                {{ __('bank.study.show_answer') }} ({{ __('bank.study.space') }})
                            </x-filament::button>
                        </div>
                    @endif
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
