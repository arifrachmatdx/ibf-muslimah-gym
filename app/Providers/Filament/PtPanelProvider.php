<?php

namespace App\Providers\Filament;

use App\Filament\Pt\Pages\Auth\Login as PtLogin;
use App\Http\Middleware\EnsureTrainerPanelAccess;
use App\Support\BrandTheme;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PtPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('pt')
            ->path('pt')
            ->login(PtLogin::class)
            ->brandName('IBF PT')
            ->brandLogo(asset('images/ibf-workout-logo.png'))
            ->brandLogoHeight('2.4rem')
            ->favicon(asset('images/favicon.png'))
            ->font('DM Sans')
            ->colors([
                'primary' => BrandTheme::primary(),
                'gray' => Color::Stone,
                'danger' => Color::Rose,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'info' => Color::Sky,
            ])
            ->defaultThemeMode(ThemeMode::Light)
            ->darkMode(false)
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                NavigationGroup::make('Aktivitas Harian')
                    ->label('Aktivitas Harian')
                    ->collapsed(false),
                NavigationGroup::make('Member & Progress')
                    ->label('Member & Progress')
                    ->collapsed(false),
            ])
            ->discoverPages(in: app_path('Filament/Pt/Pages'), for: 'App\\Filament\\Pt\\Pages')
            ->discoverWidgets(in: app_path('Filament/Pt/Widgets'), for: 'App\\Filament\\Pt\\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                // Must run after StartSession so auth()->user() is available.
                EnsureTrainerPanelAccess::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->databaseNotifications()
            ->databaseNotificationsPolling('3s')
            ->renderHook(
                PanelsRenderHook::STYLES_AFTER,
                fn (): HtmlString => new HtmlString(
                    '<link rel="stylesheet" href="'.asset('css/lbf-panel.css').'?v='.@filemtime(public_path('css/lbf-panel.css')).'">'
                    .'<link rel="preconnect" href="https://fonts.googleapis.com">'
                    .'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
                    .'<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,600;0,9..40,700;0,9..40,800&display=swap" rel="stylesheet">'
                )
            )
            ->renderHook(
                PanelsRenderHook::SCRIPTS_AFTER,
                fn (): string => view('filament.hooks.realtime-echo')->render()
            );
    }
}
