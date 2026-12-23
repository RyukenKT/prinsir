<?php

namespace App\Filament\Admin\Pages;

use App\Models\Order;
use App\Support\Bacaan;
use Filament\Pages\Page;

class Dashboard extends Page
{
    protected static ?string $slug = '/';

    protected static ?string $title = 'Dashboard';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-layout-grid';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.admin.dashboard';

    public string $antrean = '';

    protected function getViewData(): array
    {
        return [
            'jumlah' => Order::toBase()->groupBy('orderStatus')->selectRaw('orderStatus, COUNT(*) AS n')->pluck('n', 'orderStatus'),
            'perluTindakan' => Bacaan::query()->antreanAdmin($this->antrean)->oldest('updatedAt')->limit(50)->get()->map(Bacaan::bentuk(...)),
        ];
    }
}
