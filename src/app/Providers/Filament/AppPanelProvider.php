<?php

namespace App\Providers\Filament;

use App\Filament\Pages\AiSettings;
use App\Filament\Pages\AiUsage;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Filament\Actions\Action;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('')
            ->brandName(fn (): string => __('app.name'))
            ->login()
            ->multiFactorAuthentication([AppAuthentication::make()->recoverable()])
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->colors([
                'primary' => Color::Teal,
            ])
            ->pages([
                Dashboard::class,
            ])
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): View => view('filament.auth.locale-switcher'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn (): View => view('filament.topbar.target-selector'),
            )
            ->userMenuItems([
                Action::make('ai_settings')
                    ->label(fn (): string => __('ai.settings.title'))
                    ->icon('heroicon-o-cog-6-tooth')
                    ->url(fn (): string => AiSettings::getUrl()),
                Action::make('ai_usage')
                    ->label(fn (): string => __('ai.usage.navigation'))
                    ->icon('heroicon-o-chart-bar')
                    ->url(fn (): string => AiUsage::getUrl()),
                Action::make('locale_es')
                    ->label(fn (): string => __('app.locale.spanish'))
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => route('locale.switch', [
                        'locale' => 'es',
                        'redirect' => request()->getRequestUri(),
                    ]))
                    ->visible(fn (): bool => app()->getLocale() !== 'es'),
                Action::make('locale_en')
                    ->label(fn (): string => __('app.locale.english'))
                    ->icon('heroicon-o-language')
                    ->url(fn (): string => route('locale.switch', [
                        'locale' => 'en',
                        'redirect' => request()->getRequestUri(),
                    ]))
                    ->visible(fn (): bool => app()->getLocale() !== 'en'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                SecurityHeaders::class,
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
