<?php

namespace App\Filament\Designer\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;

class DetailTugas extends Page
{
    protected static ?string $slug = 'tugas/{order}';

    protected static ?string $title = 'Detail tugas';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.designer.detail-tugas';

    public string $order;

    public function mount(string $order): void
    {
        $this->ambil($order);
        $this->order = $order;
    }

    public function getHeading(): string
    {
        return '';
    }

    private function ambil(string $id): array
    {
        return Bacaan::untukDesigner(Bacaan::query()->tugas(auth()->id())->findOrFail($id));
    }

    protected function getViewData(): array
    {
        return [
            'o' => $this->ambil($this->order),
            // D3: hanya pesan yang ditautkan ke pesanan tugas ini.
            'pesan' => Bacaan::chatTugas($this->order, auth()->user()),
        ];
    }
}
