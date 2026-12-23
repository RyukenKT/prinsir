@props(['judul', 'kanvas' => false])
@php
    $u = auth()->user();
    $baru = \App\Support\Bacaan::notifikasiBaru($u);
    $chatBaru = \App\Support\Bacaan::chatBelumDibaca($u);
    $menu = [['katalog', 'Katalog', request()->routeIs('katalog', 'pesanan.buat')], ['pesanan.index', 'Pesanan Saya', request()->routeIs('pesanan.index', 'pesanan.detail')]];
    $ikon = 'relative grid size-11 place-items-center rounded-full hover:bg-tint';
    $titik = 'absolute top-1.5 right-1.5 grid min-w-4 place-items-center rounded-full bg-galat px-1 text-[10px] leading-4 font-semibold text-white';
@endphp
<x-layouts.dasar :$judul :class="$kanvas ? 'sm:bg-kanvas' : ''">
    <header class="sticky top-0 z-20 border-b border-garis bg-white">
        <div class="flex h-16 items-center gap-2 px-4 lg:px-6">
            <a href="{{ route('katalog') }}" class="text-xl font-semibold text-biru">PrintSir</a>
            <nav aria-label="Utama" class="ml-6 hidden gap-2 sm:flex">
                @foreach ($menu as [$rute, $label, $aktif])
                    <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif class="grid min-h-11 place-items-center px-3 text-sm {{ $aktif ? 'font-medium text-tinta' : 'text-abu hover:text-tinta' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-1">
                <a href="{{ route('chat') }}" class="{{ $ikon }} {{ request()->routeIs('chat') ? 'bg-tint text-biru' : '' }}" aria-label="Live Chat{{ $chatBaru ? ", $chatBaru pesan baru" : '' }}"><x-ps-message-circle class="size-5" />@if ($chatBaru)<span class="{{ $titik }}">{{ $chatBaru }}</span>@endif</a>
                <a href="{{ route('notifikasi') }}" class="{{ $ikon }} {{ request()->routeIs('notifikasi') ? 'bg-tint text-biru' : '' }}" aria-label="Notifikasi{{ $baru ? ", $baru belum dibaca" : '' }}"><x-ps-bell class="size-5" />@if ($baru)<span class="{{ $titik }}">{{ $baru }}</span>@endif</a>
                <details class="relative" x-data @click.outside="$el.open = false" @keydown.escape="$el.open = false">
                    <summary class="grid size-11 cursor-pointer list-none place-items-center rounded-full bg-tint text-xs font-semibold text-biru [&::-webkit-details-marker]:hidden" aria-label="Akun {{ $u->name }}">{{ $u->inisial() }}</summary>
                    <div class="absolute right-0 mt-2 w-60 rounded-2xl border border-garis bg-white p-2 shadow-[0_8px_24px_rgb(11_27_63/.12)]">
                        <p class="px-3 pt-2 text-sm font-medium">{{ $u->name }}</p>
                        <p class="kecil px-3 pb-2 break-all">{{ $u->email }}</p>
                        <form method="post" action="{{ route('keluar') }}">@csrf<button class="flex min-h-11 w-full cursor-pointer items-center gap-2 rounded-lg px-3 text-sm hover:bg-tint"><x-ps-log-out class="size-5" />Keluar</button></form>
                    </div>
                </details>
            </div>
        </div>
        <nav aria-label="Utama seluler" class="flex border-t border-garis sm:hidden">
            @foreach ($menu as [$rute, $label, $aktif])
                <a href="{{ route($rute) }}" @if ($aktif) aria-current="page" @endif class="grid min-h-11 flex-1 place-items-center border-b-2 text-sm {{ $aktif ? 'border-biru font-medium text-biru' : 'border-transparent text-abu' }}">{{ $label }}</a>
            @endforeach
        </nav>
    </header>
    <main id="isi" class="mx-auto max-w-[1112px] px-4 py-6 sm:py-10">{{ $slot }}</main>
</x-layouts.dasar>
