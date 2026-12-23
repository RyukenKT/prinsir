<?php

namespace App\Filament\Admin\Pages;

use App\Models\Order;
use App\Models\User;
use App\Support\Bacaan;
use Filament\Pages\Page;

class PesananDetail extends Page
{
    protected static ?string $slug = 'pesanan/{order}';

    protected static ?string $title = 'Detail pesanan';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.admin.pesanan-detail';

    public string $order;

    public function mount(string $order): void
    {
        Order::findOrFail($order);
        $this->order = $order;
    }

    public function getHeading(): string
    {
        return '';
    }

    protected function getViewData(): array
    {
        return [
            'o' => Bacaan::bentuk(Bacaan::query()->findOrFail($this->order)),
            'designer' => User::where('role', 'designer')->where('isActive', true)->orderBy('name')->get(),
            'templat' => Bacaan::toko()['templatPesan'],
        ];
    }
}
