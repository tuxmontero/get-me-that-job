<x-filament-panels::page>
    <x-filament::section :heading="__('settings.notifications.channels')" :description="__('settings.notifications.channels_description')">
        <div style="display: grid; gap: .9rem; max-width: 40rem;">
            <label style="display: grid; gap: .3rem; font-size: .78rem;">
                <span>{{ __('settings.notifications.timezone') }}</span>
                <input class="fi-input" type="text" wire:model="timezone" placeholder="Europe/Amsterdam">
                @error('timezone') <span style="color: var(--danger-600); font-size: .72rem;">{{ $message }}</span> @enderror
            </label>
            <label style="display: flex; gap: .5rem; align-items: center; font-size: .82rem;">
                <input type="checkbox" wire:model="notify_email">
                <span>{{ __('settings.notifications.email') }}</span>
            </label>
            <label style="display: flex; gap: .5rem; align-items: center; font-size: .82rem;">
                <input type="checkbox" wire:model="notify_ntfy">
                <span>{{ __('settings.notifications.ntfy') }}</span>
            </label>
            <label style="display: grid; gap: .3rem; font-size: .78rem;">
                <span>{{ __('settings.notifications.ntfy_topic') }}</span>
                <input class="fi-input" type="text" wire:model="ntfy_topic" placeholder="gmtj-your-name">
            </label>
            <label style="display: grid; gap: .3rem; font-size: .78rem;">
                <span>{{ __('settings.notifications.webhook') }}</span>
                <input class="fi-input" type="url" wire:model="notification_webhook_url" placeholder="https://example.com/hooks/gmtj">
                @error('notification_webhook_url') <span style="color: var(--danger-600); font-size: .72rem;">{{ $message }}</span> @enderror
            </label>
            <div style="display: flex; gap: .75rem; flex-wrap: wrap;">
                <x-filament::button wire:click="save" icon="heroicon-o-check">{{ __('settings.notifications.save') }}</x-filament::button>
                <x-filament::button color="gray" wire:click="testNtfy" icon="heroicon-o-paper-airplane">{{ __('settings.notifications.test_ntfy') }}</x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-panels::page>
