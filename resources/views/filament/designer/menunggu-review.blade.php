<x-filament-panels::page>
    <p class="text-abu">Desain yang sudah kamu kirim dan sedang dicek Admin. Kamu akan diberi tahu kalau ada revisi.</p>
    <ul class="grid gap-6 md:grid-cols-2">@forelse ($tugas as $o)@php($v = last($o['versions']))<x-kartu-tugas :$o><span><span class="kecil block">Dikirim</span>@waktu($v['uploadedAt'])</span><span class="text-right"><span class="kecil block">Versi</span><span class="kode">v{{ $v['versionNumber'] }}</span></span></x-kartu-tugas>@empty<li class="kartu text-center text-abu md:col-span-2">Tidak ada desain yang menunggu review.</li>@endforelse</ul>
</x-filament-panels::page>
