<?php

namespace App\Filament\Admin\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;

class KatalogTarif extends Page
{
    protected static ?string $slug = 'katalog-tarif';

    protected static ?string $title = 'Katalog & Tarif';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-package';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.admin.katalog-tarif';

    protected function getViewData(): array
    {
        return ['produk' => Bacaan::produk()];
    }
}
