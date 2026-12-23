<?php

namespace App\Support;

use Filament\Enums\UserMenuPosition;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** Tampilan yang sama untuk panel Admin dan Designer. Login memakai /masuk. */
class TemaPanel
{
    public static function terapkan(Panel $panel): Panel
    {
        return $panel
            ->brandName('PrintSir')
            ->darkMode(false)
            ->font('Poppins', provider: LocalFontProvider::class)
            ->viteTheme('resources/css/filament/tema.css')
            ->colors([
                'primary' => Color::hex('#1045C5'), 'gray' => Color::Slate, 'success' => Color::hex('#15803D'),
                'warning' => Color::hex('#B45309'), 'danger' => Color::hex('#B91C1C'),
            ])
            ->sidebarWidth('16rem')
            ->topbar(false)
            ->maxContentWidth('full')
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => Blade::render("@vite('resources/js/app.js')"))
            ->middleware([
                EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class,
                VerifyCsrfToken::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class], isPersistent: true);
    }
}
