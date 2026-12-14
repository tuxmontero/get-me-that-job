<div class="mb-6 flex items-center justify-center gap-3 text-sm">
    <span class="text-gray-500 dark:text-gray-400">{{ __('app.locale.language') }}</span>

    @foreach (config('app.supported_locales') as $code => $label)
        <x-filament::link
            :href="route('locale.switch', ['locale' => $code, 'redirect' => request()->getRequestUri()])"
            :color="app()->getLocale() === $code ? 'primary' : 'gray'"
            tag="a"
        >
            {{ $label }}
        </x-filament::link>
    @endforeach
</div>
