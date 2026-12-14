@php
    $topics = $question->topics->map(fn ($topic) => is_array($topic->name) ? ($topic->name['es'] ?? $topic->name['en'] ?? '') : $topic->name);
@endphp

<div style="display: grid; gap: .75rem; font-size: .85rem;">
    <div style="font-weight: 600; font-size: .95rem;">{{ $question->prompt }}</div>
    <div>
        <strong>{{ __('bank.fields.topics') }}:</strong> {{ $topics->implode(' · ') }}
        · <strong>{{ __('bank.fields.difficulty') }}:</strong> {{ $question->difficulty->getLabel() }}
        · <strong>{{ __('bank.fields.type') }}:</strong> {{ $question->type->getLabel() }}
        · <strong>{{ __('bank.fields.language') }}:</strong> {{ strtoupper($question->language) }}
    </div>
    @if ($question->options)
        <ol style="padding-left: 1.2rem;">
            @foreach ($question->options as $option)
                <li>{{ $option }}</li>
            @endforeach
        </ol>
    @endif
    <div>
        <strong>{{ __('bank.fields.answer') }}:</strong>
        <div class="fi-prose" style="margin-top: .35rem;">{{ $question->reference_answer ?? '—' }}</div>
    </div>
    @if ($question->explanation)
        <div><strong>{{ __('bank.fields.explanation') }}:</strong> {{ $question->explanation }}</div>
    @endif
    <div style="font-size: .75rem; color: var(--gray-500);">
        {{ __('bank.fields.source') }}: {{ $question->source?->name ?? '—' }}
        @if ($question->source?->license)
            · {{ $question->source->license }}
        @endif
        @if ($question->source?->url)
            · <a href="{{ $question->source->url }}" target="_blank" rel="noopener" style="text-decoration: underline;">{{ __('bank.actions.original') }}</a>
        @endif
    </div>
</div>
