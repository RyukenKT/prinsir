<x-filament-panels::page>
    <div class="flex flex-wrap gap-3">
        <div class="min-w-64 flex-1"><label class="label" for="cari">Cari</label><input id="cari" type="search" wire:model.live.debounce.300ms="cari" class="isian" placeholder="Kode pesanan atau nama customer"></div>
        <div class="w-full sm:w-80"><label class="label" for="status">Status</label><select id="status" wire:model.live="status" class="isian"><option value="">Semua status</option>@foreach (App\Enums\OrderStatus::cases() as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach</select></div>
    </div>
    <section class="kartu"><p class="mb-2 text-sm text-abu" aria-live="polite">{{ $pesanan->total() }} pesanan</p><x-tabel-pesanan :$pesanan />
        @if ($pesanan->hasPages())<nav aria-label="Halaman" class="mt-4 flex items-center justify-between gap-3 text-sm"><button type="button" class="tombol tombol-garis" wire:click="previousPage" @disabled($pesanan->onFirstPage())>Sebelumnya</button><span>Halaman {{ $pesanan->currentPage() }} dari {{ $pesanan->lastPage() }}</span><button type="button" class="tombol tombol-garis" wire:click="nextPage" @disabled(! $pesanan->hasMorePages())>Berikutnya</button></nav>@endif</section>
</x-filament-panels::page>
