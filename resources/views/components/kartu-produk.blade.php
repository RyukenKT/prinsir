@props(['produk', 'url' => null])
<li {{ $attributes->class("flex flex-col rounded-2xl border border-garis bg-white p-3 sm:p-4") }}>
    <img src="{{ $produk['foto'] }}" alt="Contoh {{ $produk['nama'] }}" width="500" height="400" loading="lazy" class="aspect-[7/6] w-full rounded-lg object-cover">
    <h3 class="judul-3 mt-3">{{ $produk['nama'] }}</h3>
    <p class="mt-1 text-sm text-abu">{{ $produk['ukuran'] }}</p>
    <p class="kecil mt-2">Mulai dari</p>
    <p class="tabular-nums"><span class="text-xl font-semibold whitespace-nowrap">@rupiah($produk['harga'])</span> <span class="text-sm whitespace-nowrap text-abu">/ {{ $produk['satuan'] }}</span></p>
    <div class="mt-auto pt-3"><a href="{{ $url ?? $produk['url'] }}" class="tombol tombol-utama w-full" aria-label="Pesan {{ $produk['nama'] }}">Pesan</a></div>
</li>
