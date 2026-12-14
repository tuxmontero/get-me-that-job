@auth
    @php
        $targets = auth()->user()->targets()->orderBy('company_name')->get();
        $current = app(\App\Support\ActiveTarget::class)->get();
    @endphp

    @if ($targets->isNotEmpty())
        <div style="display: flex; align-items: center; min-width: 14rem;">
            <x-filament::input.wrapper>
                <x-filament::input.select
                    onchange="window.location.href = this.value"
                    aria-label="{{ __('targets.switcher.label') }}"
                >
                    @foreach ($targets as $target)
                        <option
                            value="{{ route('targets.activate', ['target' => $target->id, 'redirect' => request()->getRequestUri()]) }}"
                            @selected($current?->id === $target->id)
                        >
                            {{ $target->company_name }} · {{ $target->role_title }}
                        </option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    @endif
@endauth
