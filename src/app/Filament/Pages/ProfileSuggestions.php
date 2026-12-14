<?php

namespace App\Filament\Pages;

use App\Models\ProfileSuggestion;
use App\Services\Ai\ProfileSuggestionManager;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ProfileSuggestions extends Page
{
    protected static ?string $slug = 'profile/suggestions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.profile-suggestions';

    public function getTitle(): string|Htmlable
    {
        return __('ai.suggestions.title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return __('ai.suggestions.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('ai.suggestions.subheading');
    }

    public static function getNavigationLabel(): string
    {
        return __('ai.suggestions.navigation');
    }

    /** @return Collection<int, ProfileSuggestion> */
    public function suggestions(): Collection
    {
        return ProfileSuggestion::query()
            ->where('user_id', Auth::id())
            ->where('status', 'proposed')
            ->latest('id')
            ->get();
    }

    public function accept(int $suggestionId): void
    {
        $suggestion = ProfileSuggestion::query()->where('user_id', Auth::id())->find($suggestionId);

        if ($suggestion === null) {
            return;
        }

        app(ProfileSuggestionManager::class)->accept($suggestion);

        Notification::make()->title(__('ai.suggestions.notifications.accepted'))->success()->send();
    }

    public function discard(int $suggestionId): void
    {
        $suggestion = ProfileSuggestion::query()->where('user_id', Auth::id())->find($suggestionId);

        if ($suggestion === null) {
            return;
        }

        app(ProfileSuggestionManager::class)->discard($suggestion);

        Notification::make()->title(__('ai.suggestions.notifications.discarded'))->success()->send();
    }
}
