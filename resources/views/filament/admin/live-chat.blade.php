<x-filament-panels::page>
    <nav class="flex gap-2" aria-label="Jenis percakapan">@foreach (['customer' => ['Customer', '/admin/live-chat'], 'designer' => ['Designer', '/admin/live-chat?tugas=semua']] as $k => [$label, $url])<a href="{{ $url }}" class="chip" @if (($k === 'designer') === (bool) $tugas) aria-current="true" @endif>{{ $label }}@if ($lencana[$k]) <span class="ml-1 font-semibold" aria-label="{{ $lencana[$k] }} belum dibaca">{{ $lencana[$k] }}</span>@endif</a>@endforeach</nav>
    @if ($tugas)
        <x-chat-tugas :daftar="$daftarTugas" :pilih="$tugas" />
    @else
    <div class="grid overflow-hidden rounded-2xl border border-garis bg-white lg:grid-cols-[260px_1fr] xl:h-[calc(100dvh-8rem)] xl:grid-cols-[250px_1fr_260px]">
        <div class="overflow-y-auto border-b border-garis p-3 lg:border-r lg:border-b-0"><h1 class="judul-2 p-3">Live Chat</h1>
            <ul>@foreach ($daftar as $p)<li><a href="?customer={{ $p['customerId'] }}" @if ($aktif?->userId === $p['customerId']) aria-current="true" @endif class="flex gap-3 rounded-lg p-3 hover:bg-tint aria-[current=true]:bg-tint"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-tint text-xs font-semibold text-biru">{{ $p['inisial'] }}</span><span class="min-w-0 flex-1 text-sm"><span class="flex justify-between gap-2"><span class="font-medium">{{ $p['nama'] }}</span>@if ($p['belumDibaca'])<span class="grid min-w-5 place-items-center rounded-full bg-biru px-1 text-xs text-white" aria-label="{{ $p['belumDibaca'] }} belum dibaca">{{ $p['belumDibaca'] }}</span>@endif</span><span class="block truncate text-abu">{{ $p['terakhir']['dariSaya'] ? 'Anda: ' : '' }}{{ $p['terakhir']['message'] }}</span></span></a></li>@endforeach</ul></div>
        @if ($aktif)
            <div class="flex h-[70dvh] min-h-0 min-w-0 flex-col xl:h-auto" wire:ignore><div class="border-b border-garis px-6 py-4"><h2 class="judul-3">{{ $aktif->name }}</h2><p class="kecil">Customer</p></div>
                <x-chat class="flex-1" :url-pesan="route('admin.aksi.chat.pesan', $aktif->userId)" :url-kirim="route('admin.aksi.chat.kirim', $aktif->userId)" :url-baca="route('admin.aksi.chat.baca', $aktif->userId)" :pesanan="$pesananCustomer" :$dipilih url-order="/admin/pesanan" kosong="Customer ini belum mengirim pesan." /></div>
            <aside class="overflow-y-auto border-t border-garis p-6 lg:col-span-2 xl:col-span-1 xl:border-t-0 xl:border-l"><h2 class="judul-3">Pesanan customer</h2><ul class="mt-3 space-y-3">@forelse ($pesananCustomer as $o)<li><a href="/admin/pesanan/{{ $o['orderId'] }}" class="block rounded-xl border border-garis p-3 text-sm hover:border-biru"><span class="kode">{{ $o['orderCode'] }}</span><span class="block">{{ $o['judul'] }}</span><x-status :status="$o['orderStatus']" class="mt-1" /></a></li>@empty<li class="text-sm text-abu">Belum ada pesanan.</li>@endforelse</ul></aside>
        @endif
    </div>
    @endif
</x-filament-panels::page>
