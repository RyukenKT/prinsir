@php use App\Enums\OrderStatus as S; @endphp
<x-filament-panels::page>
    <form action="/admin/pesanan" class="relative max-w-md"><label class="sr-only" for="cari">Cari pesanan</label><x-ps-search class="absolute top-3.5 left-4 size-5 text-abu" /><input id="cari" name="cari" type="search" class="isian pl-12" placeholder="Cari kode pesanan atau nama customer"></form>
    <ul class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([[S::New, 'Pesanan baru'], [S::PaymentVerification, 'Bukti bayar masuk'], [S::AdminDesignReview, 'Desain menunggu review'], [S::ReadyForPickup, 'Siap diambil']] as [$st, $label])
            <li><a href="/admin/pesanan?status={{ $st->value }}" class="kartu block hover:border-biru"><span class="kecil block uppercase">{{ $label }}</span><span class="block text-[2rem] font-semibold tabular-nums">{{ $jumlah->get($st->value, 0) }}</span><span class="text-sm text-biru">perlu tindakan</span></a></li>
        @endforeach
    </ul>
    <section class="kartu">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3"><h2 class="judul-2">Antrean tindakan</h2>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Filter antrean">@foreach (['' => 'Semua', 'baru' => 'Pesanan baru', 'pembayaran' => 'Pembayaran', 'desain' => 'Desain', 'produksi' => 'Produksi'] as $k => $l)<button type="button" wire:click="$set('antrean', '{{ $k }}')" class="chip min-h-9! cursor-pointer" aria-pressed="{{ $antrean === $k ? 'true' : 'false' }}">{{ $l }}</button>@endforeach</div></div>
        <x-tabel-pesanan :pesanan="$perluTindakan" />
    </section>
    <section class="kartu"><div class="flex items-center justify-between"><h2 class="judul-3">Pesanan per status</h2><p class="text-sm text-abu">Total {{ $jumlah->sum() }} pesanan</p></div>
        <ul class="mt-3 grid gap-x-10 lg:grid-cols-2">@foreach (S::cases() as $st)<li><a href="/admin/pesanan?status={{ $st->value }}" class="flex min-h-12 items-center justify-between border-b border-garis hover:bg-tint"><x-status :status="$st" /><span class="text-sm tabular-nums">{{ $jumlah->get($st->value, 0) }}</span></a></li>@endforeach</ul></section>
</x-filament-panels::page>
