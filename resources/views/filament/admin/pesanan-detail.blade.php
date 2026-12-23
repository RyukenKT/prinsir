@php
    use App\Enums\OrderStatus as S;
    $s = $o['orderStatus']; $aksi = fn ($n) => route("admin.aksi.$n", $o['orderId']);
    $versi = collect($o['versions'])->last(); $bukti = collect($o['payments'])->last();
    $produksi = [S::ReadyForProduction, S::InProduction, S::ReadyForPickup, S::Completed]; $tahap = array_search($s, $produksi, true);
    $bisaBatal = $o['lewatTenggat'] || in_array($s, [...App\Models\Order::BISA_KEMBALI, S::ReadyForProduction]);
    $tunggu = ! in_array($s, [S::New, S::PaymentVerification, S::AdminDesignReview, S::ReadyForProduction, S::InProduction, S::ReadyForPickup]) && ! ($s === S::Designing && ! $o['designerId']);
@endphp
<x-filament-panels::page>
    <header class="flex flex-wrap items-center gap-3"><a href="/admin/pesanan" class="grid size-11 place-items-center rounded-full hover:bg-tint" aria-label="Kembali ke daftar pesanan"><x-ps-arrow-left class="size-5" /></a><h1 class="kode text-base!">{{ $o['orderCode'] }}</h1><x-status :status="$s" /><p class="text-sm text-abu">{{ $o['customerName'] }} · {{ $o['judul'] }}</p></header>
    <div class="grid items-start gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            @if ($tahap !== false)
                <section class="kartu"><h2 class="judul-3 mb-4">Tahap produksi</h2><ol class="grid gap-4 sm:grid-cols-4">@foreach ($produksi as $i => $p)<li @if ($i === $tahap) aria-current="step" @endif class="border-t-4 pt-2 text-sm {{ $i < $tahap ? 'border-tinta' : ($i === $tahap ? 'border-biru font-medium text-biru' : 'border-garis text-abu') }}">{{ $p->label() }}@if ($h = collect($o['history'])->firstWhere('status', $p))<span class="kecil block">@waktu($h['changedAt'])</span>@endif</li>@endforeach</ol></section>
            @endif
            @if ($s === S::PaymentVerification || $bukti)
                <section class="kartu"><div class="flex items-center justify-between"><h2 class="judul-3">Bukti transfer</h2></div>
                    <ul class="mt-2 divide-y divide-garis text-sm">@foreach ($o['payments'] as $p)<li class="py-3"><p><a href="{{ $p['url'] }}" target="_blank" rel="noopener" class="text-biru underline">{{ $p['fileName'] }}</a> · tagihan @rupiah($p['amount'])</p><p class="kecil">Diunggah @waktu($p['proofUploadedAt']) WIB · {{ ['pending' => 'Menunggu verifikasi', 'verified' => 'Valid', 'rejected' => 'Ditolak'][$p['paymentStatus']] }}</p>@if ($p['verificationNotes'])<p class="mt-1 text-peringatan">{{ $p['verificationNotes'] }}</p>@endif @if ($loop->last && $p['gambar'])<a href="{{ $p['url'] }}" target="_blank" rel="noopener"><img src="{{ $p['url'] }}" alt="{{ $p['fileName'] }}" class="mt-3 max-h-96 w-full rounded-lg border border-garis object-contain p-3"></a>@endif</li>@endforeach</ul>
                </section>
            @endif
            @if ($versi)
                <section class="kartu"><div class="flex items-center justify-between"><h2 class="judul-3">{{ $versi['customerAction'] === 'approved' ? 'Desain final' : 'Desain' }} <span class="kode text-biru">v{{ $versi['versionNumber'] }}</span></h2>@if ($versi['customerAction'] === 'approved')<span class="kecil flex items-center gap-1"><x-ps-lock class="size-4" />Terkunci untuk produksi</span>@endif</div>
                    <img src="{{ $versi['previewURL'] }}" alt="Preview desain v{{ $versi['versionNumber'] }}" class="mt-3 max-h-96 w-full rounded-lg border border-garis object-contain p-3"><a href="{{ $versi['masterURL'] }}" class="tombol tombol-garis mt-3">Unduh Master ({{ $versi['masterName'] }})</a><p class="kecil mt-3">Catatan Designer</p><p class="text-sm">{{ $versi['notes'] }}</p>
                    @if (count($o['versions']) > 1)<h3 class="mt-4 font-medium">Versi sebelumnya</h3><ul class="mt-1 space-y-1 text-sm">@foreach (array_slice($o['versions'], 0, -1) as $v)<li><span class="kode text-biru">v{{ $v['versionNumber'] }}</span> {{ $v['comments'] ? "Revisi customer: {$v['comments']}" : "Dikembalikan: {$v['adminNotes']}" }}</li>@endforeach</ul>@endif</section>
            @endif
            <section class="kartu"><h2 class="judul-3">Spesifikasi</h2><dl class="mt-2 divide-y divide-garis text-sm">@foreach (['Produk' => $o['judul'], ...$o['specs'], 'Jumlah' => "{$o['quantity']} {$o['unit']}"] as $k => $v)<div class="flex justify-between gap-4 py-2.5"><dt class="text-abu">{{ $k }}</dt><dd>{{ $v }}</dd></div>@endforeach</dl></section>
            @if ($o['file'])<section class="kartu"><h2 class="judul-3">File customer</h2><p class="mt-2 flex items-center gap-2 text-sm"><x-ps-file-text class="size-5 text-abu" />{{ $o['file']['fileName'] }} · {{ $o['file']['ukuran'] }}</p>@if ($o['file']['validationNotes'])<p class="mt-1 text-sm text-peringatan">Diminta unggah ulang: {{ $o['file']['validationNotes'] }}</p>@endif<a href="{{ $o['file']['url'] }}" class="tombol tombol-garis mt-3">Unduh File</a></section>@endif
            @if ($o['brief'])<section class="kartu"><h2 class="judul-3">Brief</h2><p class="mt-2 text-sm">{{ $o['brief']['description'] }}</p><p class="mt-1 text-sm text-abu">Ukuran {{ $o['brief']['ukuran'] }}</p>@if ($o['brief']['references'])<div class="mt-3 flex flex-wrap gap-3">@foreach ($o['brief']['references'] as $r)<a href="{{ $r['url'] }}" target="_blank" rel="noopener" class="tombol-teks text-sm text-biru underline">@if ($r['gambar'])<img src="{{ $r['url'] }}" alt="Referensi {{ $loop->iteration }}" class="h-24 rounded-lg">@else Buka file referensi @endif</a>@endforeach</div>@endif</section>@endif
        </div>

        <div class="space-y-6">
            <section class="kartu space-y-4"><h2 class="judul-3">Tindakan</h2>
                @if ($o['designService'] === 'assisted' && $o['designerId'])<dl class="space-y-2 text-sm"><div class="flex justify-between"><dt class="text-abu">Designer</dt><dd>{{ $o['designerName'] }}</dd></div><div class="flex justify-between"><dt class="text-abu">Estimasi</dt><dd>{{ $o['designEta']?->translatedFormat('j M Y') ?? 'Belum diisi' }}</dd></div></dl><x-kuota :sisa="$o['sisaRevisi']" />@endif

                @if ($s === S::New)
                    <div x-data="{ khusus: false }"><p class="text-sm text-abu">Harga dihitung sistem</p><p class="text-xl font-semibold tabular-nums">@rupiah($o['totalPrice'])</p>
                        <form method="post" action="{{ $aksi('review') }}" x-data="formAksi" @submit.prevent="kirim" class="mt-3 space-y-3"><input type="hidden" name="decision" value="passed">
                            <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" name="kind" value="custom" x-model="khusus" @if ($o['needsCustomQuote']) required @endif class="size-5 accent-biru">Penawaran harga khusus</label>
                            <fieldset x-show="khusus" x-cloak :disabled="!khusus" class="space-y-3"><div><label class="label" for="printCost">Biaya cetak (Rp)</label><input id="printCost" name="printCost" type="number" min="0" step="1" required class="isian" value="{{ $o['totalPrice'] }}"></div>@if ($o['designService'] === 'assisted')<div><label class="label" for="designCost">Jasa desain (Rp)</label><input id="designCost" name="designCost" type="number" min="0" step="1" required class="isian"></div>@endif<div><label class="label" for="notes">Catatan untuk customer</label><textarea id="notes" name="notes" maxlength="500" class="isian"></textarea></div></fieldset>
                            <x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">Loloskan</button></form></div>
                    @if ($o['file'])<button type="button" class="tombol tombol-garis w-full" onclick="document.getElementById('unggah-ulang').showModal()">Minta Unggah Ulang</button>@endif
                @elseif ($s === S::PaymentVerification)
                    <dl class="divide-y divide-garis text-sm tabular-nums"><div class="flex justify-between py-2"><dt class="text-abu">Tagihan</dt><dd class="font-semibold">@rupiah($o['totalPrice'])</dd></div></dl>
                    <form method="post" action="{{ $aksi('pembayaran') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3"><input type="hidden" name="decision" value="verified"><div><label class="label" for="amount">Nominal di bukti (Rp)</label><input id="amount" name="amount" type="number" min="1" step="1" required class="isian"></div><x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">Valid</button></form>
                    <button type="button" class="tombol tombol-bahaya w-full" onclick="document.getElementById('bukti-tolak').showModal()">Tidak Valid</button>
                @elseif ($s === S::Designing)
                    @if ($o['designerId'])<p class="text-sm text-abu">Alihkan tugas bila Designer berhalangan. Designer lama langsung kehilangan akses dan estimasi diisi ulang.</p>@endif
                    <form method="post" action="{{ $aksi('penugasan') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3"><div><label class="label" for="designerId">Designer</label><select id="designerId" name="designerId" required class="isian"><option value="">Pilih designer</option>@foreach ($designer->where('userId', '<>', $o['designerId']) as $d)<option value="{{ $d->userId }}">{{ $d->name }}</option>@endforeach</select></div><div><label class="label" for="instructions">Instruksi tambahan (opsional)</label><textarea id="instructions" name="instructions" maxlength="1000" class="isian min-h-24"></textarea><p class="kecil mt-1">Terlihat oleh designer</p></div><x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">{{ $o['designerId'] ? 'Alihkan Tugas' : 'Tugaskan' }}</button></form>
                @elseif ($s === S::AdminDesignReview)
                    <form method="post" action="{{ $aksi('desain') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3"><input type="hidden" name="decision" value="passed"><input type="hidden" name="versionNumber" value="{{ $versi['versionNumber'] }}"><x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">Teruskan ke Customer</button></form>
                    <button type="button" class="tombol tombol-garis w-full" onclick="document.getElementById('kembalikan').showModal()">Kembalikan ke Designer</button>
                @elseif (in_array($s, [S::ReadyForProduction, S::InProduction, S::ReadyForPickup]))
                    <button type="button" class="tombol tombol-utama w-full" onclick="document.getElementById('produksi').showModal()">{{ [S::ReadyForProduction->value => 'Mulai Cetak', S::InProduction->value => 'Tandai Siap Diambil', S::ReadyForPickup->value => 'Catat Pengambilan'][$s->value] }}</button>
                @endif
                @if ($o['lewatTenggat'])<x-info nada="peringatan" ikon="ps-alert-triangle">Batas bayar lewat sejak @waktu($o['quote']['paymentDueAt']) WIB.</x-info>@endif
                @if ($tunggu)<p class="text-sm text-abu">{{ match (true) { in_array($s, [S::Completed, S::Cancelled]) => 'Pesanan sudah ditutup.', $s === S::Designing => 'Menunggu Designer mengunggah versi.', default => 'Menunggu tindakan Customer.' } }}</p>@endif
                @if ($bisaBatal)<button type="button" class="tombol tombol-bahaya w-full" onclick="document.getElementById('batalkan').showModal()">Batalkan Pesanan</button>@endif
                @if ($s === S::Cancelled)
                    @if ($o['alasanBatal'])<p class="text-sm">Alasan: {{ $o['alasanBatal'] }}</p>@endif
                    @if ($o['refund'])<x-info nada="sukses" ikon="ps-check-circle">@rupiah($o['refund']['amount']) dikembalikan pada @tanggal($o['refund']['transferredAt']){{ $o['refund']['referenceNo'] ? ' · '.$o['refund']['referenceNo'] : '' }}.</x-info>
                    @elseif ($o['danaKembali'])
                        <x-info nada="peringatan" ikon="ps-alert-triangle">Transfer @rupiah($o['danaKembali']) ke {{ $o['customerName'] }}, lalu catat di sini. Minta nomor rekeningnya lewat Live Chat.</x-info>
                        <form method="post" action="{{ $aksi('pengembalian') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-3"><div><label class="label" for="transferredAt">Tanggal transfer</label><input id="transferredAt" name="transferredAt" type="date" required max="{{ today()->toDateString() }}" value="{{ today()->toDateString() }}" class="isian"><x-galat nama="transferredAt" /></div><div><label class="label" for="referenceNo">Nomor referensi (opsional)</label><input id="referenceNo" name="referenceNo" maxlength="100" class="isian"></div><x-hasil-aksi /><button class="tombol tombol-utama w-full" :disabled="mengirim">Catat Pengembalian Dana</button></form>
                    @endif
                @endif
            </section>
            @if ($o['quote'])<x-harga :quote="$o['quote']" />@endif
            <section class="kartu"><h2 class="judul-3">Live Chat</h2><p class="mt-1 text-sm text-abu">Buka percakapan {{ $o['customerName'] }} dengan pesanan ini terpilih.</p><a href="/admin/live-chat?customer={{ $o['customerId'] }}&pesanan={{ $o['orderId'] }}" class="tombol tombol-garis mt-3 w-full">Buka Live Chat<x-ps-message-circle /></a></section>
            <section class="kartu"><h2 class="judul-3 mb-4">Riwayat status</h2><x-timeline :riwayat="$o['history']" /></section>
        </div>
    </div>

    @php($alasan = [
        'unggah-ulang' => [S::New, 'Minta customer mengunggah ulang file?', 'review', 'needs_reupload', 'Alasan ini dikirim ke customer', 'Resolusi di bawah 150 dpi untuk ukuran 2×1 m', 'Kirim Permintaan'],
        'bukti-tolak' => [S::PaymentVerification, 'Tolak bukti transfer?', 'pembayaran', 'rejected', 'Customer bisa mengunggah bukti baru', 'Nominal di bukti tidak sesuai tagihan', 'Tolak Bukti'],
        'kembalikan' => [S::AdminDesignReview, 'Kembalikan ke designer?', 'desain', 'returned', 'Tidak mengurangi kuota revisi customer', 'Tambah outline putih di logo', 'Kembalikan'],
    ])
    @foreach ($alasan as $id => [$untuk, $judul, $rute, $nilai, $bantu, $contoh, $tombol])
        @if ($s === $untuk)
            <x-dialog :$id :$judul><form method="post" action="{{ $aksi($rute) }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="decision" value="{{ $nilai }}">@if ($versi)<input type="hidden" name="versionNumber" value="{{ $versi['versionNumber'] }}">@endif<div><label class="label" for="alasan-{{ $id }}">Alasan</label><textarea id="alasan-{{ $id }}" name="notes" required maxlength="1000" placeholder="{{ $contoh }}" class="isian min-h-30">{{ $id === 'unggah-ulang' ? $templat : '' }}</textarea><p class="kecil mt-1.5">{{ $bantu }}</p><x-galat nama="notes" /></div><x-hasil-aksi /><div class="flex justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-utama" :disabled="mengirim">{{ $tombol }}</button></div></form></x-dialog>
        @endif
    @endforeach
    @if ($bisaBatal)
        <x-dialog id="batalkan" judul="Batalkan pesanan {{ $o['orderCode'] }}?"><form method="post" action="{{ $aksi('batal') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="refund" value="{{ $o['danaKembali'] }}">
            <p class="text-abu">Tindakan ini tidak bisa diurungkan. {{ $o['lewatTenggat'] ? 'Pesanan belum dibayar.' : ($o['danaKembali'] ? 'Dana yang harus kamu transfer kembali:' : 'Pesanan sudah Siap Produksi, jadi dana tidak dikembalikan.') }}</p>
            @if ($o['danaKembali'])<p class="text-xl font-semibold tabular-nums">@rupiah($o['danaKembali'])</p>@endif
            <div><label class="label" for="reason">Alasan{{ $o['lewatTenggat'] ? ' (opsional)' : '' }}</label><textarea id="reason" name="reason" maxlength="1000" @required(! $o['lewatTenggat']) class="isian min-h-24"></textarea><p class="kecil mt-1.5">Dikirim ke customer</p><x-galat nama="reason" /></div>
            <x-hasil-aksi /><div class="flex justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Kembali</button><button class="tombol tombol-bahaya" :disabled="mengirim">Ya, Batalkan</button></div></form></x-dialog>
    @endif
    @if ($tahap !== false && $tahap < 3)
        <x-dialog id="produksi" :judul="['Mulai cetak pesanan ini?', 'Tandai Siap Diambil?', 'Barang sudah diserahkan?'][$tahap]"><form method="post" action="{{ $aksi('produksi') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4"><input type="hidden" name="orderStatus" value="{{ $produksi[$tahap + 1]->value }}"><p class="text-abu">{{ $tahap === 2 ? "Cocokkan kode {$o['orderCode']} dengan yang ditunjukkan customer. Pesanan akan ditutup." : 'Customer akan menerima notifikasi.' }}</p><x-hasil-aksi /><div class="flex justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-utama" :disabled="mengirim">Ya, Tandai</button></div></form></x-dialog>
    @endif
</x-filament-panels::page>
