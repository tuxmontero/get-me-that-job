<x-filament-panels::page>
    <form wire:submit="save">
        <x-filament::section>
            {{ $this->form }}
        </x-filament::section>

        @if (auth()->user()?->profile?->cvs?->isNotEmpty())
            <x-filament::section :heading="__('profile.cv_history.heading')" :description="__('profile.cv_history.description')">
                <div style="display: grid; gap: .5rem;">
                    @foreach (auth()->user()->profile->cvs()->latest('version')->get() as $cv)
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: .7rem .9rem; border: 1px solid var(--gray-200); border-radius: .65rem;">
                            <div>
                                <div style="font-weight: 600; font-size: .9rem;">{{ __('profile.cv_history.version', ['version' => $cv->version]) }} · {{ $cv->filename }}</div>
                                <div style="font-size: .78rem; color: var(--gray-500);">
                                    {{ $cv->created_at?->toDateTimeString() }}
                                    @if ($cv->is_primary)
                                        · {{ __('profile.cv_history.primary') }}
                                    @endif
                                </div>
                            </div>
                            <x-filament::badge :color="$cv->is_primary ? 'success' : 'gray'" size="sm">
                                {{ $cv->is_primary ? __('profile.cv_history.primary') : __('profile.cv_history.archived') }}
                            </x-filament::badge>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>
        @endif

        <div style="display: flex; justify-content: flex-end; gap: .75rem; margin-top: 1rem;">
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Resources\UserSkills\UserSkillResource::getUrl()">
                {{ __('profile.actions.go_to_skills') }}
            </x-filament::button>
            <x-filament::button type="submit" icon="heroicon-o-check">
                {{ __('profile.actions.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
