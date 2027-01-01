{{-- Chat internal Admin–Designer, satu percakapan per tugas. Dipakai di kedua panel. --}}
@props(['daftar', 'pilih'])
@php
    $peran = auth()->user()->role;
    $aktif = $daftar->firstWhere('orderId', $pilih) ?? (in_array($pilih, ['', 'semua']) ? $daftar->first() : null);
    $nama = fn ($t) => $peran === 'admin' ? $t['designer'] : $t['judul'];
    $urlOrder = $peran === 'admin' ? '/admin/pesanan' : '/designer/tugas';
@endphp
<div class="grid overflow-hidden rounded-2xl border border-garis bg-white lg:grid-cols-[260px_1fr] xl:h-[calc(100dvh-12rem)]">
    <div class="max-h-60 overflow-y-auto border-b border-garis p-3 lg:max-h-none lg:border-r lg:border-b-0"><h1 class="judul-2 p-3">{{ $peran === 'admin' ? 'Chat Designer' : 'Chat Admin' }}</h1>
        <ul>@forelse ($daftar as $t)<li><a href="?tugas={{ $t['orderId'] }}" @if ($aktif && $aktif['orderId'] === $t['orderId']) aria-current="true" @endif class="block rounded-lg p-3 text-sm hover:bg-tint aria-[current=true]:bg-tint"><span class="flex justify-between gap-2"><span class="font-medium">{{ $nama($t) }}</span>@if ($t['belumDibaca'])<span class="grid min-w-5 place-items-center rounded-full bg-biru px-1 text-xs text-white" aria-label="{{ $t['belumDibaca'] }} belum dibaca">{{ $t['belumDibaca'] }}</span>@endif</span><span class="kode block">{{ $t['orderCode'] }}</span><span class="block truncate text-abu">{{ $t['terakhir'] ?? 'Belum ada pesan' }}</span></a></li>@empty<li class="p-3 text-sm text-abu">{{ $peran === 'admin' ? 'Belum ada tugas yang dipegang Designer.' : 'Belum ada tugas untukmu.' }}</li>@endforelse</ul></div>
    @if ($aktif)
        @php($url = fn ($aksi) => route("$peran.aksi.chat-tugas.$aksi", $aktif['orderId']))
        <div class="flex h-[70dvh] min-h-0 min-w-0 flex-col xl:h-auto" wire:ignore><div class="border-b border-garis px-6 py-4"><h2 class="judul-3">{{ $nama($aktif) }}</h2><p class="kecil"><a href="{{ $urlOrder }}/{{ $aktif['orderId'] }}" class="text-biru underline">{{ $aktif['orderCode'] }}</a> · Customer tidak melihat percakapan ini</p></div>
            <x-chat class="flex-1" :url-pesan="$url('pesan')" :url-kirim="$url('kirim')" :url-baca="$url('baca')" :$urlOrder kosong="Tulis pesan pertama untuk membahas tugas ini." :tutup="$aktif['terbuka'] ? null : 'Tugas ini sudah ditutup. Percakapan hanya bisa dibaca.'" /></div>
    @elseif ($daftar->isNotEmpty())
        <p class="p-6 text-sm text-abu">Percakapan untuk tugas ini tidak ditemukan. Pilih tugas dari daftar.</p>
    @endif
</div>
