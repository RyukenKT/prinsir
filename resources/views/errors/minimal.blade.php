<x-layouts.dasar :judul="$__env->yieldContent('title')">
    <main id="isi" class="mx-auto grid min-h-[80vh] max-w-md content-center px-4 text-center">
        <p class="text-6xl font-semibold text-biru">@yield('code')</p>
        <h1 class="judul-2 mt-4">@switch((int) trim($__env->yieldContent('code')))@case(403) Halaman ini bukan untuk akunmu @break @case(404) Halaman tidak ditemukan @break @case(419) Sesi berakhir, muat ulang halaman @break @default Terjadi kesalahan @endswitch</h1>
        <a href="{{ auth()->user()?->beranda() ?? route('beranda') }}" class="tombol tombol-utama mx-auto mt-6">Kembali</a>
    </main>
</x-layouts.dasar>
