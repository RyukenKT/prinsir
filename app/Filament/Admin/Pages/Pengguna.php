<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use Filament\Pages\Page;

class Pengguna extends Page
{
    protected static ?string $slug = 'pengguna';

    protected static ?string $title = 'Pengguna';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-users';

    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.admin.pengguna';

    protected function getViewData(): array
    {
        return ['pengguna' => User::orderBy('name')->get()->groupBy(fn ($u) => $u->role === 'customer' ? 'Customer' : 'Staf')->sortKeysDesc()];
    }
}
