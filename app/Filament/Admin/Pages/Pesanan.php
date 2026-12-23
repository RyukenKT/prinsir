<?php

namespace App\Filament\Admin\Pages;

use App\Models\Order;
use App\Support\Bacaan;
use Filament\Pages\Page;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

class Pesanan extends Page
{
    use WithPagination;

    protected static ?string $slug = 'pesanan';

    protected static ?string $title = 'Pesanan';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-clipboard-list';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.admin.pesanan';

    #[Url]
    public string $cari = '';

    #[Url]
    public string $status = '';

    public static function getNavigationBadge(): ?string
    {
        return (string) Order::antreanAdmin()->count() ?: null;
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $kata = '%'.addcslashes(trim($this->cari), '%_\\').'%';

        return ['pesanan' => Bacaan::query()
            ->when($this->status, fn ($q) => $q->where('orderStatus', $this->status))
            ->when(trim($this->cari), fn ($q) => $q->where(fn ($q) => $q->where('orderCode', 'like', $kata)->orWhereRelation('customer', 'name', 'like', $kata)))
            ->latest('updatedAt')->orderBy('orderId')->paginate(20)->through(Bacaan::bentuk(...))];
    }
}
