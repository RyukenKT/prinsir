<?php

namespace App\Filament\Designer\Pages;

use App\Enums\OrderStatus as S;
use App\Support\Bacaan;
use Filament\Pages\Page;

class TugasSaya extends Page
{
    protected static ?string $slug = '/';

    protected static ?string $title = 'Tugas Saya';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-pen-tool';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.designer.tugas';

    public string $status = '';

    protected function getViewData(): array
    {
        return ['tugas' => Bacaan::tugas(auth()->id())->filter(fn ($o) => in_array($o['orderStatus'], $this->status ? [S::from($this->status)] : [S::Designing, S::AdminDesignReview]))];
    }
}
