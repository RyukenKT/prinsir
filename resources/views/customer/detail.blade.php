@php
    use App\Enums\OrderStatus as S;
    $s = $o['orderStatus']; $q = $o['quote']; $aksi = fn ($n) => route("pesanan.$n", $o['orderId']);
    $terbaru = collect($o['versions'])->last(); $tinjau = $s === S::WaitingCustomerReview && $terbaru; $khusus = ($q['kind'] ?? null) === 'custom';
    // Penawaran khusus sudah punya tombol Tolak, yang juga membatalkan pesanan.
    $bisaBatal = in_array($s, App\Models\Order::BISA_BATAL) && ! ($s === S::WaitingPriceConfirmation && $khusus);
    $tolakBayar = collect($o['payments'])->last()['verificationNotes'] ?? null;
@endphp
<x-layouts.customer :judul="$o['orderCode']" kanvas>
    <div class="mb-6">
        <div class="flex items-center gap-2"><a href="{{ route('pesanan.index') }}" class="-ml-3 grid size-11 place-items-center rounded-full text-biru hover:bg-tint" aria-label="Kembali ke Pesanan Saya"><x-ps-arrow-left class="size-5" /></a><h1 class="text-xl font-semibold">{{ $o['orderCode'] }}</h1></div>
        <x-status :status="$s" /><p class="kecil mt-1.5">{{ $o['judul'] }} · dipesan @waktu($o['createdAt']) WIB</p>
        @if (in_array($s, App\Models\Order::DIKERJAKAN))<p class="mt-3 text-sm">Estimasi jadi: <span class="font-semibold">{{ $o['estimatedCompletion']?->translatedFormat('l, j F Y') ?? 'menunggu diisi Admin' }}</span></p>@endif
    </div>
    <div class="grid items-start gap-6 lg:grid-cols-[1fr_320px]">
        <div class="min-w-0 space-y-4">
            {{-- Keterangan giliran --}}
            @switch($s)
                @case(S::New)<x-info nada="netral" ikon="ps-clock">Admin sedang memeriksa spesifikasi dan {{ $o['file'] ? 'filemu' : 'briefmu' }}. Rincian harga dikirim setelah lolos.</x-info>@break
                @case(S::NeedsReupload)<x-info nada="peringatan" ikon="ps-alert-triangle"><strong class="font-semibold">File perlu diunggah ulang.</strong> {{ $o['file']['validationNotes'] }}</x-info>@break
                @case(S::WaitingPriceConfirmation)<x-info nada="aksi" ikon="ps-hand">{{ $khusus ? 'Admin mengirim penawaran khusus. Terima untuk lanjut bayar, atau tolak untuk membatalkan pesanan.' : 'Harga sudah dihitung. Konfirmasi untuk lanjut ke pembayaran.' }}</x-info>@break
                @case(S::WaitingPayment)<x-info nada="aksi" ikon="ps-hand">Transfer @rupiah($o['totalPrice']) sebelum @waktu($q['paymentDueAt']) WIB</x-info>@break
                @case(S::PaymentRejected)<x-info nada="peringatan" ikon="ps-alert-triangle"><strong class="font-semibold">Bukti belum bisa diterima.</strong> {{ $tolakBayar }} Unggah bukti baru di bawah.</x-info>@break
                @case(S::PaymentVerification)<x-info ikon="ps-loader">Bukti transfer sudah masuk dan sedang diperiksa Admin.</x-info>@break
                @case(S::Designing)<x-info ikon="ps-loader">{{ $o['designEta'] ? 'Desain sedang dikerjakan. Estimasi desain selesai '.$o['designEta']->translatedFormat('j M Y').'.' : 'Pembayaran valid. Estimasi desain selesai akan muncul setelah desainer mengisinya.' }}</x-info>@break
                @case(S::AdminDesignReview)<x-info ikon="ps-loader">Desain sedang diperiksa Admin sebelum dikirim ke kamu.</x-info>@break
                @case(S::WaitingCustomerReview)<x-info nada="aksi" ikon="ps-hand">Desain v{{ $terbaru['versionNumber'] }} siap ditinjau.</x-info>@break
                @case(S::ReadyForProduction)<x-info nada="netral" ikon="ps-clock">Pesanan menunggu giliran cetak.</x-info>@break
                @case(S::InProduction)<x-info ikon="ps-loader">Pesanan sedang dicetak.</x-info>@break
                @case(S::ReadyForPickup)<x-info nada="sukses" ikon="ps-check-circle">Pesananmu siap diambil di toko. Buka {{ $toko['jam'] }} WIB.</x-info>@break
                @case(S::Completed)<x-info nada="sukses" ikon="ps-check-circle">Pesanan sudah diambil. Terima kasih!</x-info>@break
                @case(S::Cancelled)<x-info nada="galat" ikon="ps-x-circle">Pesanan ini dibatalkan.{{ $o['alasanBatal'] ? ' '.$o['alasanBatal'] : '' }}</x-info>@break
            @endswitch

            @if ($s === S::ReadyForPickup)
                <section class="kartu"><h2 class="text-sm font-medium">Ambil di toko</h2><p class="mt-2">{{ $toko['nama'] }}</p><p class="mt-1 text-sm text-abu">Tunjukkan kode <span class="kode text-tinta">{{ $o['orderCode'] }}</span> ke kasir saat mengambil pesanan.</p></section>
            @endif

            @if ($tinjau)
                <section class="kartu">
                    <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="kode text-biru">v{{ $terbaru['versionNumber'] }}</h2><x-status :status="$s" /></div>
                    <a href="{{ $terbaru['previewURL'] }}" target="_blank" rel="noopener" class="mt-3 block rounded-lg border border-garis bg-white p-3" aria-label="Perbesar preview v{{ $terbaru['versionNumber'] }}"><img src="{{ $terbaru['previewURL'] }}" alt="Preview desain v{{ $terbaru['versionNumber'] }}" class="mx-auto aspect-[4/3] max-h-96 w-full object-contain"></a>
                    <p class="kecil mt-3">Catatan Designer</p><p class="text-sm">{{ $terbaru['notes'] }}</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" class="tombol tombol-utama flex-1 px-3" onclick="document.getElementById('setujui').showModal()">Setujui Desain</button>
                        @if ($o['sisaRevisi'] > 0)<button type="button" class="tombol tombol-garis flex-1 px-3" onclick="document.getElementById('revisi').showModal()">Ajukan Revisi</button>@endif
                    </div>
                </section>
                <x-kuota :sisa="$o['sisaRevisi']" />
                @if ($o['sisaRevisi'] === 0)<x-info nada="peringatan" ikon="ps-alert-triangle">Kuota revisi habis, desain hanya bisa disetujui.</x-info>
                @elseif ($o['sisaRevisi'] === 1)<x-info nada="peringatan" ikon="ps-alert-triangle">Ini kesempatan revisi terakhir. Setelahnya desain hanya bisa disetujui.</x-info>@endif
            @endif

            @if ($q)<x-harga :quote="$q" />@if ($q['notes'])<p class="px-1 text-sm text-abu">Catatan penawaran: {{ $q['notes'] }}</p>@endif @endif

            @if ($s === S::WaitingPriceConfirmation)
                <section class="kartu"><h2 class="judul-3">Kebijakan dan kuota revisi</h2><ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-abu">@foreach ($toko['kebijakan'] as $k)<li>{{ $k }}</li>@endforeach</ul></section>
                <form method="post" action="{{ $aksi('harga') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3">
                    <x-hasil-aksi />
                    <div class="flex flex-wrap gap-2"><button name="decision" value="accepted" class="tombol tombol-utama min-h-13 flex-1" :disabled="mengirim">{{ $khusus ? 'Terima Penawaran' : 'Konfirmasi Harga' }}</button>
                    @if ($khusus)<button type="button" class="tombol tombol-garis min-h-13 flex-1" onclick="document.getElementById('tolak').showModal()">Tolak Penawaran</button>@endif</div>
                </form>
            @endif

            @if (in_array($s, [S::WaitingPayment, S::PaymentRejected]))
                <section class="kartu flex items-center justify-between gap-3" x-data="{ tersalin: false }"><div><h2 class="text-sm font-medium">Rekening tujuan</h2><p class="mt-1 tabular-nums">{{ $toko['rekening']['bank'] }} · {{ $toko['rekening']['nomor'] }}</p><p class="kecil">a.n. {{ $toko['rekening']['nama'] }}</p><p class="kecil text-sukses" aria-live="polite" x-text="tersalin ? 'Nomor rekening disalin' : ''"></p></div>
                    <button type="button" class="tombol tombol-garis size-11 shrink-0 p-0" aria-label="Salin nomor rekening" @click="navigator.clipboard.writeText(@js($toko['rekening']['nomor'])).then(() => tersalin = true)"><x-ps-copy /></button></section>
                <form method="post" action="{{ $aksi('pembayaran') }}" enctype="multipart/form-data" x-data="formBayar" @submit.prevent="kirim" @file-dipilih="bukti = $event.detail.nama" class="space-y-4">
                    <div class="flex items-start gap-3"><input type="checkbox" id="setuju" name="policyAccepted" value="1" x-model="setuju" required class="mt-0.5 size-5 shrink-0 accent-biru"><label for="setuju" class="text-sm">Saya sudah membaca kebijakan pembatalan & kuota revisi (3 kali)</label></div>
                    <button type="button" class="tombol tombol-teks" onclick="document.getElementById('kebijakan').showModal()">Lihat Kebijakan</button>
                    <x-dropzone name="proof" label="Bukti transfer (JPG, PNG, PDF)" :format="['jpg', 'png', 'pdf']" required /><x-galat nama="proof" />
                    <x-hasil-aksi />
                    <button class="tombol tombol-utama min-h-13 w-full" :disabled="mengirim || !setuju || !bukti">Unggah Bukti Bayar</button>
                </form>
                <x-dialog id="kebijakan" judul="Kebijakan pembatalan & revisi"><ul class="list-disc space-y-2 pl-5 text-sm">@foreach ($toko['kebijakan'] as $k)<li>{{ $k }}</li>@endforeach</ul><form method="dialog" class="mt-6 text-right"><button class="tombol tombol-utama">Mengerti</button></form></x-dialog>
            @endif

            @if ($s === S::NeedsReupload)
                <form method="post" action="{{ $aksi('file') }}" enctype="multipart/form-data" x-data="formAksi" @submit.prevent="kirim" class="kartu space-y-4"><x-dropzone name="file" label="File pengganti" :format="['pdf', 'cdr', 'ai', 'psd', 'png', 'jpg']" :maks="50" required /><x-galat nama="file" /><x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">Kirim File Pengganti</button></form>
            @endif

            @if ($o['payments'])
                <section class="kartu"><h2 class="judul-3">Bukti transfer</h2><ul class="mt-2 divide-y divide-garis text-sm">@foreach ($o['payments'] as $p)<li class="flex flex-wrap justify-between gap-2 py-2.5"><span><a href="{{ $p['url'] }}" target="_blank" rel="noopener" class="text-biru underline">{{ $p['fileName'] }}</a><span class="kecil block">Diunggah @waktu($p['proofUploadedAt']) WIB</span></span><span class="lencana self-start {{ ['pending' => 'nada-progres', 'verified' => 'nada-sukses', 'rejected' => 'nada-peringatan'][$p['paymentStatus']] }}">{{ ['pending' => 'Diperiksa', 'verified' => 'Valid', 'rejected' => 'Ditolak'][$p['paymentStatus']] }}</span></li>@endforeach</ul></section>
            @endif

            @php($lama = collect($o['versions'])->when($tinjau, fn ($c) => $c->slice(0, -1))->reverse())
            @if ($lama->isNotEmpty())
                <section><h2 class="judul-3 mb-2">Riwayat versi</h2><ul class="space-y-2">@foreach ($lama as $v)<li class="kartu flex items-center gap-3 py-3!"><a href="{{ $v['previewURL'] }}" target="_blank" rel="noopener" class="shrink-0"><img src="{{ $v['previewURL'] }}" alt="Preview v{{ $v['versionNumber'] }}" class="h-12 w-16 rounded border border-garis object-contain"></a><div class="text-sm"><p class="font-medium text-biru"><span class="kode">v{{ $v['versionNumber'] }}</span> · {{ $v['customerAction'] === 'approved' ? 'Disetujui, versi final' : 'Revisi diminta' }}</p>@if ($v['comments'])<p class="kecil">{{ $v['comments'] }}</p>@endif</div></li>@endforeach</ul></section>
            @endif

            <section class="kartu"><h2 class="judul-3">Ringkasan pesanan</h2><dl class="mt-2 divide-y divide-garis text-sm">@foreach (['Produk' => $o['judul'], ...$o['specs'], 'Jumlah' => "{$o['quantity']} {$o['unit']}", 'Layanan desain' => $o['designService'] === 'assisted' ? 'Dibantu desain' : 'Desain sendiri', ...($o['file'] ? ['File' => $o['file']['fileName']] : [])] as $k => $v)<div class="flex justify-between gap-4 py-2"><dt class="text-abu">{{ $k }}</dt><dd class="min-w-0 text-right break-words">{{ $v }}</dd></div>@endforeach</dl>@if ($o['brief'])<p class="kecil mt-3">Brief</p><p class="text-sm">{{ $o['brief']['description'] }}</p>@endif</section>
        </div>

        <div class="space-y-4">
            <section class="kartu"><h2 class="judul-3 mb-4">Status pesanan</h2><x-timeline :riwayat="$o['history']" /></section>
            <section class="kartu"><h2 class="judul-3">Live Chat</h2><p class="mt-1 text-sm text-abu">Tanya Admin soal pesanan ini. Pesanan otomatis terlampir pada pesanmu.</p><a href="{{ route('chat', ['order' => $o['orderId']]) }}" class="tombol tombol-garis mt-4 w-full">Buka Live Chat<x-ps-message-circle /></a></section>
            @if ($bisaBatal)<button type="button" class="tombol tombol-bahaya w-full" onclick="document.getElementById('batalkan').showModal()">Batalkan Pesanan</button>@endif
        </div>
    </div>

    @if ($tinjau)
        <x-dialog id="setujui" judul="Setujui desain v{{ $terbaru['versionNumber'] }}?">
            <form method="post" action="{{ $aksi('desain') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="reviewAction" value="approved"><input type="hidden" name="versionNumber" value="{{ $terbaru['versionNumber'] }}"><p class="text-sm text-abu">Desain dikunci untuk produksi dan tidak bisa direvisi lagi.</p><x-hasil-aksi /><div class="flex flex-wrap justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-utama" :disabled="mengirim">Setujui Desain</button></div></form>
        </x-dialog>
        @if ($o['sisaRevisi'] > 0)
            <x-dialog id="revisi" judul="Ajukan revisi v{{ $terbaru['versionNumber'] }}">
                <form method="post" action="{{ $aksi('desain') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="reviewAction" value="revision"><input type="hidden" name="versionNumber" value="{{ $terbaru['versionNumber'] }}"><div><label class="label" for="comments">Catatan revisi</label><textarea id="comments" name="comments" required maxlength="1000" class="isian min-h-30" placeholder="Tulis bagian yang perlu diubah"></textarea><p class="kecil mt-1.5">Diteruskan apa adanya ke desainer. Sisa kuota setelah ini: {{ $o['sisaRevisi'] - 1 }}.</p><x-galat nama="comments" /></div><x-hasil-aksi /><div class="flex flex-wrap justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-utama" :disabled="mengirim">Kirim Revisi</button></div></form>
            </x-dialog>
        @endif
    @endif
    @if ($bisaBatal)
        <x-dialog id="batalkan" judul="Batalkan pesanan ini?">
            <form method="post" action="{{ $aksi('batal') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><p class="text-sm text-abu">Pesanan {{ $o['orderCode'] }} akan dibatalkan dan tidak bisa diaktifkan lagi.</p>@if (in_array($s, App\Models\Order::BELUM_BAYAR))<x-info nada="peringatan" ikon="ps-alert-triangle">Sudah mentransfer? Jangan batalkan. Unggah buktinya atau hubungi Admin lewat Live Chat.</x-info>@endif<div><label class="label" for="reason">Alasan (opsional)</label><textarea id="reason" name="reason" maxlength="1000" class="isian min-h-24"></textarea><x-galat nama="reason" /></div><x-hasil-aksi /><div class="flex flex-wrap justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Kembali</button><button class="tombol tombol-bahaya" :disabled="mengirim">Ya, Batalkan</button></div></form>
        </x-dialog>
    @endif
    @if ($s === S::WaitingPriceConfirmation && $khusus)
        <x-dialog id="tolak" judul="Tolak penawaran?">
            <form method="post" action="{{ $aksi('harga') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="decision" value="rejected"><p class="text-sm text-abu">Pesanan {{ $o['orderCode'] }} akan dibatalkan.</p><div><label class="label" for="decisionNote">Alasan (opsional)</label><textarea id="decisionNote" name="decisionNote" maxlength="500" class="isian min-h-24"></textarea></div><x-hasil-aksi /><div class="flex flex-wrap justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-bahaya" :disabled="mengirim">Tolak dan Batalkan</button></div></form>
        </x-dialog>
    @endif
</x-layouts.customer>
