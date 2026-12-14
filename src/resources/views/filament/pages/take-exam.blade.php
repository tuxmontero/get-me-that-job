<x-filament-panels::page>
    <div @if ($this->aiPending) wire:poll.3s="refreshAiEvaluation" @endif>
    @php
        $session = $this->session;
        $answer = $this->currentAnswer();
        $question = $answer?->question;
    @endphp

    @if ($this->finished || $question === null)
        <x-filament::section :heading="__('bank.exam.results')" :description="__('bank.exam.results_description')">
            <div style="display: grid; gap: .75rem;">
                <div style="font-size: 2rem; font-weight: 750;">{{ $session?->score !== null ? number_format($session->score, 1).' %' : '—' }}</div>
                <div style="font-size: .85rem; color: var(--gray-600);">
                    {{ __('bank.exam.answers_count', ['count' => $session?->answers()->whereNotNull('answer')->count() ?? 0]) }}
                </div>
                <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
                    <x-filament::button tag="a" :href="\App\Filament\Pages\Exams::getUrl()">
                        {{ __('bank.exam.back_to_exams') }}
                    </x-filament::button>
                    <x-filament::button tag="a" color="gray" :href="\App\Filament\Pages\Study::getUrl()">
                        {{ __('bank.exam.study') }}
                    </x-filament::button>
                </div>
            </div>
        </x-filament::section>
    @else
        <div style="display: flex; justify-content: space-between; gap: 1rem; margin-bottom: .75rem; font-size: .8rem; color: var(--gray-500);">
            <span>{{ __('bank.exam.progress', ['answered' => $session?->answers()->whereNotNull('answer')->count() ?? 0, 'total' => $session?->answers()->count() ?? 0]) }}</span>
            @if ($session?->time_limit_minutes)
                <span>{{ __('bank.exam.time_limit_value', ['minutes' => $session->time_limit_minutes]) }}</span>
            @endif
        </div>

        <x-filament::section>
            <div style="display: grid; gap: 1rem;">
                <div style="font-size: .75rem; color: var(--gray-500);">
                    {{ $question->difficulty->getLabel() }} · {{ $question->type->getLabel() }} · {{ strtoupper($question->language) }}
                </div>
                <div style="font-size: 1.15rem; font-weight: 650; line-height: 1.45;">{{ $question->prompt }}</div>

                @if ($question->type->value === 'multiple_choice' && is_array($question->options))
                    <div style="display: grid; gap: .45rem;">
                        @foreach ($question->options as $index => $option)
                            <label style="display: flex; gap: .5rem; align-items: center; padding: .55rem .7rem; border: 1px solid var(--gray-200); border-radius: .5rem; cursor: pointer;">
                                <input type="radio" wire:model="answerInput" value="{{ $index }}">
                                <span>{{ $option }}</span>
                            </label>
                        @endforeach
                    </div>
                @elseif ($question->type->value === 'true_false')
                    <div style="display: flex; gap: .75rem;">
                        <label><input type="radio" wire:model="answerInput" value="true"> {{ __('bank.true') }}</label>
                        <label><input type="radio" wire:model="answerInput" value="false"> {{ __('bank.false') }}</label>
                    </div>
                @else
                    <textarea class="fi-input" rows="5" wire:model="answerInput" placeholder="{{ __('bank.exam.answer_placeholder') }}"></textarea>
                @endif

                @if ($this->aiPending)
                    <div style="padding: .9rem 1rem; border: 1px solid var(--warning-300); border-radius: .65rem; background: color-mix(in oklab, var(--warning-500) 10%, var(--gray-50)); font-size: .85rem;">
                        {{ __('bank.exam.ai_evaluating') }}
                    </div>
                @elseif ($this->showAnswer)
                    <div style="padding: .9rem 1rem; border: 1px solid var(--gray-200); border-radius: .65rem; background: var(--gray-50);">
                        <div style="font-size: .8rem; font-weight: 650; margin-bottom: .3rem;">{{ __('bank.study.answer') }}</div>
                        <div class="fi-prose" style="white-space: pre-wrap; font-size: .88rem;">{{ $question->reference_answer }}</div>
                        @if ($question->explanation)
                            <div style="font-size: .78rem; color: var(--gray-600); margin-top: .6rem;">{{ $question->explanation }}</div>
                        @endif
                    </div>

                    <div style="display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: .5rem;">
                        @foreach (['again' => '1', 'hard' => '2', 'good' => '3', 'easy' => '4'] as $rating => $key)
                            <x-filament::button type="button" color="{{ $rating === 'again' ? 'danger' : ($rating === 'hard' ? 'warning' : ($rating === 'good' ? 'success' : 'info')) }}" wire:click="selfGrade('{{ $rating }}')">
                                {{ __('enums.review_rating.'.$rating) }}
                            </x-filament::button>
                        @endforeach
                    </div>
                @else
                    <div style="display: flex; gap: .5rem; flex-wrap: wrap;">
                        <x-filament::button wire:click="submitAnswer" icon="heroicon-o-check">
                            {{ __('bank.exam.submit') }}
                        </x-filament::button>
                        <x-filament::button color="gray" wire:click="finish" icon="heroicon-o-stop">
                            {{ __('bank.exam.finish') }}
                        </x-filament::button>
                    </div>
                @endif

                @if ($this->feedback)
                    <div style="font-size: .8rem; color: var(--gray-600);">{{ $this->feedback }}</div>
                @endif

                @if ($this->showAnswer && $this->feedback && ! $this->aiPending)
                    <div>
                        <x-filament::button wire:click="nextQuestion" icon="heroicon-o-arrow-right">
                            {{ __('bank.exam.next') }}
                        </x-filament::button>
                    </div>
                @endif
            </div>
        </x-filament::section>
    @endif
    </div>
</x-filament-panels::page>
