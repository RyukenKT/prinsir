<?php

namespace App\Providers\Filament;

use App\Support\TemaPanel;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return TemaPanel::terapkan($panel->id('admin')->path('admin')->default()
            ->discoverPages(in: app_path('Filament/Admin/Pages'), for: 'App\\Filament\\Admin\\Pages'));
    }
}
