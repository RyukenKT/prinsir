<?php

namespace App\Filament\Designer\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;

class RiwayatDesain extends Page
{
    protected static ?string $slug = 'riwayat';

    protected static ?string $title = 'Riwayat Desain';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-history';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.designer.riwayat';

    protected function getViewData(): array
    {
        return ['tugas' => Bacaan::tugas(auth()->id())->filter(fn ($o) => collect($o['versions'])->contains('customerAction', 'approved'))];
    }
}
