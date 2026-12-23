<?php

namespace App\Filament\Designer\Pages;

use App\Enums\OrderStatus as S;
use App\Support\Bacaan;
use Filament\Pages\Page;

class MenungguReview extends Page
{
    protected static ?string $slug = 'menunggu-review';

    protected static ?string $title = 'Menunggu Review';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-clock';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.designer.menunggu-review';

    protected function getViewData(): array
    {
        return ['tugas' => Bacaan::tugas(auth()->id())->where('orderStatus', S::AdminDesignReview)];
    }
}
