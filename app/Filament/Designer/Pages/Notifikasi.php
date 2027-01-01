<?php

namespace App\Filament\Designer\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;

class Notifikasi extends Page
{
    protected static ?string $slug = 'notifikasi';

    protected static ?string $title = 'Notifikasi';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-bell';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.notifikasi';

    public static function getNavigationBadge(): ?string
    {
        return (string) Bacaan::notifikasiBaru(auth()->user()) ?: null;
    }

    protected function getViewData(): array
    {
        return ['notifikasi' => Bacaan::notifikasi(auth()->user())];
    }
}
