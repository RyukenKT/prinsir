<?php

namespace App\Filament\Admin\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;

class Pengaturan extends Page
{
    protected static ?string $slug = 'pengaturan';

    protected static ?string $title = 'Pengaturan';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-settings';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.admin.pengaturan';

    protected function getViewData(): array
    {
        return ['toko' => Bacaan::toko()];
    }
}
