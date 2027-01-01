<?php

namespace App\Filament\Admin\Pages;

use App\Models\User;
use App\Support\Bacaan;
use Filament\Pages\Page;
use Livewire\Attributes\Url;

class LiveChat extends Page
{
    protected static ?string $slug = 'live-chat';

    protected static ?string $title = 'Live Chat';

    protected static string|\BackedEnum|null $navigationIcon = 'ps-message-circle';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.admin.live-chat';

    #[Url]
    public string $customer = '';

    #[Url]
    public string $pesanan = '';

    /** Terisi: tab Designer. Nilainya orderId, atau "semua" untuk percakapan teratas. */
    #[Url]
    public string $tugas = '';

    public function getHeading(): string
    {
        return '';
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Bacaan::chatBelumDibaca(auth()->user()) ?: null;
    }

    protected function getViewData(): array
    {
        $lencana = ['customer' => Bacaan::chatBelumDibaca(auth()->user()) - $baru = Bacaan::chatTugasBelumDibaca(auth()->user()), 'designer' => $baru];
        if ($this->tugas) {
            return ['lencana' => $lencana, 'daftarTugas' => Bacaan::percakapanTugas(auth()->user())];
        }
        $daftar = Bacaan::percakapan(auth()->user());
        $aktif = User::where('role', 'customer')->find($this->customer ?: ($daftar->first()['customerId'] ?? null));
        $pesanan = Bacaan::query()->where('customerId', $aktif?->userId)->latest('updatedAt')->get()->map(Bacaan::bentuk(...));

        return ['lencana' => $lencana, 'daftar' => $daftar, 'aktif' => $aktif, 'pesananCustomer' => $pesanan, 'dipilih' => $pesanan->firstWhere('orderId', $this->pesanan)];
    }
}
