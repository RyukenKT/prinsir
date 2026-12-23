<?php

namespace App\Providers\Filament;

use App\Support\TemaPanel;
use Filament\Panel;
use Filament\PanelProvider;

class DesignerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return TemaPanel::terapkan($panel->id('designer')->path('designer')
            ->discoverPages(in: app_path('Filament/Designer/Pages'), for: 'App\\Filament\\Designer\\Pages'));
    }
}
