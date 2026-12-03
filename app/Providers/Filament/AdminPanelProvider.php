<?php

namespace App\Providers\Filament;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;
use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('LVBWB QMS HUB')
            ->brandLogo('/images/logo.png')
            ->brandLogoHeight('5rem')
            ->favicon('/images/logo.png')
            ->login()
            ->renderHook(
    PanelsRenderHook::HEAD_END,
    fn (): HtmlString => new HtmlString('
        <style>
            .fi-header-heading {
                background: linear-gradient(
                    90deg,
                    #123b70,
                    #1684d8,
                    #20a4c8,
                    #123b70
                );
                background-size: 200% auto;
                background-clip: text;
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                animation: qms-title-shimmer 5s linear infinite;
                font-weight: 800 !important;
                letter-spacing: 0.5px;
                position: relative;
                padding-bottom: 10px;
            }

            .fi-header-heading::after {
                content: "";
                position: absolute;
                bottom: 0;
                left: 0;
                width: 85px;
                height: 4px;
                border-radius: 10px;
                background: linear-gradient(
                    90deg,
                    #123b70,
                    #20a4c8
                );
                animation: qms-line-glow 3s ease-in-out infinite alternate;
            }

            @keyframes qms-title-shimmer {
                to {
                    background-position: 200% center;
                }
            }

            @keyframes qms-line-glow {
                from {
                    width: 85px;
                    opacity: 0.7;
                }
                to {
                    width: 145px;
                    opacity: 1;
                }
            }

            @media (prefers-reduced-motion: reduce) {
                .fi-header-heading,
                .fi-header-heading::after {
                    animation: none;
                }
            }
        </style>
    ')
)
            ->colors([
                'primary' => Color::Green,
            ])
            ->discoverResources(
                in: app_path('Filament/Resources'),
                for: 'App\\Filament\\Resources'
            )
            ->discoverPages(
                in: app_path('Filament/Pages'),
                for: 'App\\Filament\\Pages'
            )
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(
                in: app_path('Filament/Widgets'),
                for: 'App\\Filament\\Widgets'
            )
            ->widgets([
                \App\Filament\Widgets\QmsOverview::class,
            ])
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
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
