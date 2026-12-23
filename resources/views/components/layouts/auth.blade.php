@props(['judul'])
<x-layouts.dasar :$judul>
    <div class="lg:grid lg:min-h-screen lg:grid-cols-[560px_1fr]">
        <div class="permukaan-biru px-4 py-5 lg:p-20">
            <a href="{{ route('beranda') }}" class="text-xl font-semibold">PrintSir</a>
            <p class="display mt-8 text-[2.75rem] text-lime lg:mt-10 lg:text-[4rem]">pesan cetak, pantau sampai jadi.</p>
            <ul class="mt-8 hidden space-y-5 lg:block">@foreach (['Status real-time', 'Revisi tercatat per versi', 'Ambil di toko'] as $i)<li class="flex gap-3"><x-ps-check class="size-5 text-lime" />{{ $i }}</li>@endforeach</ul>
        </div>
        <main id="isi" class="mx-auto flex w-full max-w-[432px] flex-col justify-center px-4 py-6">
            <h1 class="judul-1 mb-6">{{ $judul }}</h1>
            {{ $slot }}
        </main>
    </div>
</x-layouts.dasar>
