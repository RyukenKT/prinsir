<x-filament-panels::page>
    <p class="text-abu">Desain yang sudah disetujui customer. Versi final terkunci untuk produksi.</p>
    <ul class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">@forelse ($tugas as $o)<x-kartu-tugas :$o><span><span class="kecil block">Versi final</span><span class="kode">v{{ last($o['versions'])['versionNumber'] }}</span></span><span class="text-right"><span class="kecil block">Revisi</span>{{ $o['revisiTerpakai'] }}/3</span></x-kartu-tugas>@empty<li class="kartu text-center text-abu md:col-span-2 xl:col-span-3">Belum ada desain yang disetujui.</li>@endforelse</ul>
</x-filament-panels::page>
