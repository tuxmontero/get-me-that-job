<x-filament-panels::page>
    @php
        $question = $this->currentQuestion();
        $flashcard = $this->currentFlashcard();
        $dueCount = $this->getDueCount();
    @endphp

    <div
        x-data
        @keydown.window.space.prevent="if (! $event.target.matches('input, textarea')) $wire.reveal()"
        @keydown.window="if (['1','2','3','4'].includes($event.key) && $wire.showAnswer) $wire.rate({1:'again',2:'hard',3:'good',4:'easy'}[$event.key])"
    >
        @if ($question === null && $flashcard === null)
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

                @if ($this->decks()->isNotEmpty())
                    <div style="margin-top: 1.2rem; display: grid; gap: .5rem;">
                        <div style="font-size: .78rem; font-weight: 650;">{{ __('cards.study.decks') }}</div>
                        @foreach ($this->decks() as $deck)
                            <div style="display: flex; justify-content: space-between; gap: .75rem; align-items: center; padding: .55rem .7rem; border: 1px solid var(--gray-200); border-radius: .5rem; font-size: .8rem;">
                                <span>{{ $deck->name }} · {{ $deck->cards_count }}</span>
                                <x-filament::button size="xs" color="gray" type="button" wire:click="startDeck({{ $deck->id }})">
                                    {{ __('cards.study.study_deck') }}
                                </x-filament::button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-filament::section>
        @else
            <div style="display: flex; justify-content: space-between; gap: 1rem; align-items: center; margin-bottom: .75rem; font-size: .8rem; color: var(--gray-500);">
                <span>{{ __('bank.study.due_count', ['count' => $dueCount]) }}</span>
                <span>{{ __('bank.study.reviewed', ['count' => $reviewed]) }} · {{ __('cards.study.correct_count', ['count' => $correct]) }}</span>
            </div>

            @if ($summary)
                <div style="margin-bottom: .75rem; padding: .7rem .9rem; border: 1px solid var(--success-300); border-radius: .6rem; background: color-mix(in oklab, var(--success-500) 10%, var(--gray-50)); font-size: .82rem;">
                    {{ $summary }}
                </div>
            @endif

            <x-filament::section>
                @if ($question !== null)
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
                                    <x-filament::button type="button" color="{{ $rating === 'again' ? 'danger' : ($rating === 'hard' ? 'warning' : ($rating === 'good' ? 'success' : 'info')) }}" wire:click="rate('{{ $rating }}')">
                                        {{ __('enums.review_rating.'.$rating) }} ({{ $key }})
                                    </x-filament::button>
                                @endforeach
                            </div>
                            <div style="display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;">
                                @if ($lastInterval)
                                    <div style="font-size: .75rem; color: var(--gray-500);">{{ __('bank.study.next_due', ['when' => $lastInterval]) }}</div>
                                @endif
                                @if ($lastLogId)
                                    <x-filament::button size="xs" color="gray" type="button" wire:click="undoLast" icon="heroicon-o-arrow-uturn-left">
                                        {{ __('cards.study.undo') }}
                                    </x-filament::button>
                                @endif
                            </div>
                        @else
                            <div>
                                <x-filament::button wire:click="reveal" icon="heroicon-o-eye">
                                    {{ __('bank.study.show_answer') }} ({{ __('bank.study.space') }})
                                </x-filament::button>
                            </div>
                        @endif
                    </div>
                @elseif ($flashcard !== null)
                    <div style="display: grid; gap: 1.15rem;">
                        <div style="font-size: .75rem; color: var(--gray-500);">
                            {{ $flashcard->deck?->name }} · {{ $flashcard->type->getLabel() }} · {{ strtoupper($flashcard->language) }}
                        </div>
                        <div style="font-size: 1.35rem; font-weight: 650; line-height: 1.45;">{!! nl2br(e($flashcard->front)) !!}</div>

                        @if ($flashcard->type->value === 'type_in' && ! $showAnswer)
                            <div style="display: grid; gap: .5rem;">
                                <input class="fi-input" type="text" wire:model="typedAnswer" placeholder="{{ __('cards.study.type_answer') }}">
                                <div>
                                    <x-filament::button wire:click="checkTyped" icon="heroicon-o-check">
                                        {{ __('cards.study.check') }}
                                    </x-filament::button>
                                </div>
                            </div>
                        @elseif ($showAnswer)
                            <div style="padding: 1rem; border: 1px solid var(--gray-200); border-radius: .75rem; background: var(--gray-50);">
                                <div style="font-size: .8rem; font-weight: 650; margin-bottom: .35rem;">{{ __('bank.study.answer') }}</div>
                                <div class="fi-prose" style="white-space: pre-wrap; font-size: .9rem;">{!! nl2br(e($flashcard->back)) !!}</div>
                                @if ($flashcard->extra)
                                    <div style="margin-top: .7rem; font-size: .8rem; color: var(--gray-600);">{{ $flashcard->extra }}</div>
                                @endif
                                @if ($typedFeedback)
                                    <div style="margin-top: .6rem; font-size: .8rem; font-weight: 600;">{{ $typedFeedback }}</div>
                                @endif
                            </div>

                            <div style="display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .5rem;">
                                @foreach (['again' => '1', 'hard' => '2', 'good' => '3', 'easy' => '4'] as $rating => $key)
                                    <x-filament::button type="button" color="{{ $rating === 'again' ? 'danger' : ($rating === 'hard' ? 'warning' : ($rating === 'good' ? 'success' : 'info')) }}" wire:click="rate('{{ $rating }}')">
                                        {{ __('enums.review_rating.'.$rating) }} ({{ $key }})
                                    </x-filament::button>
                                @endforeach
                            </div>
                            @if ($lastLogId)
                                <div>
                                    <x-filament::button size="xs" color="gray" type="button" wire:click="undoLast" icon="heroicon-o-arrow-uturn-left">
                                        {{ __('cards.study.undo') }}
                                    </x-filament::button>
                                </div>
                            @endif
                        @else
                            <div>
                                <x-filament::button wire:click="reveal" icon="heroicon-o-eye">
                                    {{ __('bank.study.show_answer') }} ({{ __('bank.study.space') }})
                                </x-filament::button>
                            </div>
                        @endif
                    </div>
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
