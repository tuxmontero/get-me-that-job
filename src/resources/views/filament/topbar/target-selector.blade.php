@auth
    @php
        $workContext = app(\App\Support\WorkContext::class);
        $profiles = auth()->user()->profiles()->active()->get();
        $activeProfile = $workContext->profile();
        $activeTarget = $workContext->target();
        $targets = ($activeProfile !== null
            ? $activeProfile->targets()
            : auth()->user()->targets())
            ->orderBy('company_name')
            ->get();
    @endphp

    @if ($profiles->isNotEmpty())
        <div style="display: flex; align-items: center; gap: .5rem; min-width: 24rem; flex-wrap: wrap;">
            <x-filament::input.wrapper>
                <x-filament::input.select
                    onchange="window.location.href = this.value"
                    aria-label="{{ __('work_context.profile_label') }}"
                    style="min-width: 11rem;"
                >
                    <option value="{{ route('work-context.profile', ['redirect' => request()->getRequestUri()]) }}" @selected($activeProfile === null)>
                        {{ __('work_context.all_profiles') }}
                    </option>
                    @foreach ($profiles as $profile)
                        <option
                            value="{{ route('work-context.profile', ['profile' => $profile->id, 'redirect' => request()->getRequestUri()]) }}"
                            @selected($activeProfile?->id === $profile->id)
                        >
                            {{ $profile->name }}
                        </option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>

            <x-filament::input.wrapper>
                <x-filament::input.select
                    onchange="window.location.href = this.value"
                    aria-label="{{ __('work_context.target_label') }}"
                    style="min-width: 12rem;"
                >
                    <option value="{{ route('work-context.target', ['redirect' => request()->getRequestUri()]) }}" @selected($activeTarget === null)>
                        {{ __('work_context.all_targets') }}
                    </option>
                    @foreach ($targets as $target)
                        <option
                            value="{{ route('work-context.target', ['target' => $target->id, 'redirect' => request()->getRequestUri()]) }}"
                            @selected($activeTarget?->id === $target->id)
                        >
                            {{ $target->company_name }} · {{ $target->role_title }}
                        </option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
    @endif
@endauth
