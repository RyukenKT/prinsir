<?php

namespace App\Filament\Designer\Pages;

use App\Support\Bacaan;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class LiveChat extends Page
{
    protected static ?string $slug = 'live-chat';

    protected static ?string $title = 'Live Chat';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-message-circle';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.designer.live-chat';

    #[Url]
    public string $tugas = '';

    public function getHeading(): string
    {
        return '';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Bacaan::chatTugasBelumDibaca(auth()->user()) ?: null;
    }

    protected function getViewData(): array
    {
        return ['daftarTugas' => Bacaan::percakapanTugas(auth()->user())];
    }
}
