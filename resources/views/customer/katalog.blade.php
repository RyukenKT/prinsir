<x-layouts.customer judul="Katalog">
    <h1 class="judul-1">Mau cetak apa hari ini?</h1>
    <p class="mt-1 text-abu">Pilih produk, isi spesifikasi, dan unggah desainmu.</p>
    <x-info class="mt-5">Pembayaran transfer penuh, batas 24 jam setelah harga dikonfirmasi. Pengambilan di toko.</x-info>
    <div x-data="{ k: '' }">
        <div class="mt-5 flex gap-2 overflow-x-auto p-1" role="group" aria-label="Kategori">
            @foreach (['' => 'Semua', 'print' => 'Print', 'stiker' => 'Stiker', 'banner' => 'Banner'] as $nilai => $label)
                <button type="button" class="chip cursor-pointer" @click="k = '{{ $nilai }}'" :aria-pressed="k === '{{ $nilai }}'">{{ $label }}</button>
            @endforeach
        </div>
        <ul class="mt-4 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach ($katalog as $k)<x-kartu-produk :produk="$k" x-show="!k || k === '{{ $k['kategori'] }}'" />@endforeach
        </ul>
    </div>
</x-layouts.customer>
