@php
    use App\Enums\OrderStatus as S;
    $dikerjakan = $o['orderStatus'] === S::Designing; $kunci = $o['designEta'] ? null : 'Isi estimasi selesai terlebih dahulu.';
    $berikut = count($o['versions']) + 1; $revisi = collect($o['versions'])->where('customerAction', 'revision')->last();
@endphp
<x-filament-panels::page>
    <header class="flex items-start gap-2"><a href="/designer" class="grid size-11 shrink-0 place-items-center rounded-full text-biru hover:bg-tint" aria-label="Kembali ke Tugas Saya"><x-ps-arrow-left class="size-5" /></a><div><div class="flex flex-wrap items-center gap-3"><h1 class="kode text-base!">{{ $o['orderCode'] }}</h1><x-status :status="$o['orderStatus']" /></div><p class="text-sm text-abu">{{ $o['judul'] }} · {{ $o['quantity'] }} {{ $o['unit'] }} · {{ implode(' · ', $o['specs']) }}</p></div></header>
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_450px]">
        <div class="space-y-6">
            <section class="kartu space-y-4"><h2 class="judul-3">Brief dari customer</h2><p>{{ $o['brief']['description'] }}</p><p><span class="kecil block">Ukuran</span>{{ $o['brief']['ukuran'] }}</p>
                @if ($o['brief']['references'])<div><p class="kecil mb-2">Gambar referensi</p><div class="grid grid-cols-3 gap-3">@foreach ($o['brief']['references'] as $r)<a href="{{ $r['url'] }}" target="_blank" rel="noopener" class="tombol-teks text-sm text-biru underline">@if ($r['gambar'])<img src="{{ $r['url'] }}" alt="Referensi {{ $loop->iteration }}" class="aspect-[4/3] w-full rounded-lg object-cover">@else Buka file referensi @endif</a>@endforeach</div></div>@endif
                @if ($o['instructions'])<div class="info nada-progres flex-col gap-1!"><p class="font-medium">Instruksi Admin</p><p class="text-tinta">{{ $o['instructions'] }}</p></div>@endif
                @if ($revisi)<div><p class="kecil mb-2">Catatan revisi terakhir</p><div class="rounded-lg border border-garis p-3 text-sm"><span class="kode text-biru">v{{ $revisi['versionNumber'] }}</span> {{ $revisi['comments'] }}<span class="kecil block">Diteruskan apa adanya dari customer</span></div></div>@endif</section>
            <section class="kartu"><h2 class="judul-3">Pesan customer dan Admin</h2><p class="kecil">Hanya baca. Hanya pesan yang ditautkan ke pesanan ini.</p>
                <ul class="mt-4 space-y-3">@forelse ($pesan as $p)<li class="rounded-lg bg-kanvas p-3 text-sm"><p class="break-words whitespace-pre-wrap">{{ $p['message'] }}</p><p class="kecil mt-1">{{ $p['pengirim'] }} · @waktu(\Carbon\Carbon::parse($p['sentAt'])) WIB</p></li>@empty<li class="text-sm text-abu">Belum ada pesan untuk pesanan ini.</li>@endforelse</ul></section>
            <section class="kartu"><h2 class="judul-3">Ada pertanyaan soal tugas ini?</h2><a href="/designer/live-chat?tugas={{ $o['orderId'] }}" class="tombol tombol-garis mt-3 w-full">Chat Admin<x-ps-message-circle /></a></section>
        </div>
        <section class="kartu space-y-5"><h2 class="judul-3">Unggah desain</h2>
            @if ($dikerjakan)
                <form method="post" action="{{ route('designer.aksi.estimasi', $o['orderId']) }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3"><div><label class="label" for="designEta">Estimasi selesai</label><div class="flex flex-wrap gap-2"><input id="designEta" name="designEta" type="date" required min="{{ today()->toDateString() }}" value="{{ $o['designEta']?->toDateString() }}" class="isian w-auto! flex-1"><button class="tombol tombol-garis" :disabled="mengirim">Simpan Estimasi</button></div><x-galat nama="designEta" /></div><x-hasil-aksi /></form>
                <form method="post" action="{{ route('designer.aksi.versi', $o['orderId']) }}" enctype="multipart/form-data" x-data="formAksi" @submit.prevent="kirim" class="space-y-4">
                    <x-dropzone name="preview" label="Preview (PNG/JPG)" :format="['png', 'jpg']" :maks="50" required :nonaktif="$kunci" /><x-galat nama="preview" />
                    <x-dropzone name="master" label="File master (CDR/AI/PDF)" :format="['cdr', 'ai', 'pdf']" :maks="50" required :nonaktif="$kunci" /><x-galat nama="master" />
                    <div><label class="label" for="notes">Catatan untuk Admin dan customer</label><textarea id="notes" name="notes" maxlength="500" class="isian" @disabled($kunci)></textarea></div>
                    <x-hasil-aksi /><button class="tombol tombol-utama min-h-13 w-full" @if ($kunci) disabled @else :disabled="mengirim" @endif>Unggah Versi v{{ $berikut }}<x-ps-upload /></button></form>
            @else<x-info nada="netral" ikon="ps-lock">Unggahan ditutup pada status {{ $o['orderStatus']->label() }}.</x-info>@endif
            <div class="border-t border-garis pt-4"><h3 class="kecil mb-2">Riwayat versi</h3><ul class="space-y-2">@forelse (array_reverse($o['versions']) as $v)<li class="flex gap-3 rounded-lg border border-garis p-3 text-sm"><a href="{{ $v['previewURL'] }}" target="_blank" rel="noopener" class="shrink-0"><img src="{{ $v['previewURL'] }}" alt="Preview v{{ $v['versionNumber'] }}" class="h-12 w-16 object-contain"></a><div class="min-w-0"><p><span class="kode text-biru">v{{ $v['versionNumber'] }}</span> · {{ match (true) { $v['customerAction'] === 'approved' => 'Disetujui customer', $v['customerAction'] === 'revision' => 'Revisi customer', $v['adminDecision'] === 'returned' => 'Dikembalikan Admin', $v['adminDecision'] === 'pending' => 'Diperiksa Admin', default => 'Menunggu customer' } }}</p><p class="kecil">{{ $v['adminNotes'] ?? $v['comments'] ?? $v['notes'] }}</p><a href="{{ $v['masterURL'] }}" class="text-biru underline">Unduh master</a></div></li>@empty<li class="rounded-lg border border-garis p-6 text-center text-sm"><x-ps-inbox class="mx-auto mb-2 size-7 text-abu" />Belum ada versi.</li>@endforelse</ul></div>
        </section>
    </div>
</x-filament-panels::page>
