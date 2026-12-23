@php
    $banner = $produk['perMeter'];
    // Parameter URL hanya dipakai bila cocok dengan opsi produk.
    $awal = [
        'opsi' => collect($produk['options'])->map(fn ($d, $g) => array_key_exists((string) request($g), $d) ? request($g) : array_key_first($d)),
        'jumlah' => 1, 'panjang' => min(50, max(1, (int) request('panjang', 1))), 'lebar' => min(50, max(1, (int) request('lebar', 1))),
    ];
@endphp
<x-layouts.customer :judul="'Pesan '.strtolower($produk['name'])">
    <form method="post" action="{{ route('pesanan.simpan') }}" enctype="multipart/form-data" novalidate x-data="formPesanan(@js($produk), @js($awal))" @submit.prevent="langkah === 3 ? kirim($event) : lanjut()" @file-dipilih="if ($event.detail.name === 'file') { file = $event.detail.nama; galat = {} }" class="pb-24 lg:pb-0">
        @csrf
        <input type="hidden" name="productId" value="{{ $produk['productId'] }}">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <h1 class="judul-1 outline-none!" x-ref="judul" tabindex="-1">Pesan {{ strtolower($produk['name']) }}</h1>
            <ol class="flex w-full items-center text-xs font-medium sm:w-auto" aria-label="Langkah pemesanan">
                @foreach (['Spesifikasi', 'Desain', 'Ringkasan'] as $l)
                    <li class="flex items-center {{ $loop->last ? '' : 'flex-1' }}" :aria-current="langkah === {{ $loop->iteration }} && 'step'">
                        <button type="button" @click="ke({{ $loop->iteration }})" :disabled="langkah <= {{ $loop->iteration }}" class="flex min-h-11 items-center gap-1.5 enabled:cursor-pointer" :class="langkah === {{ $loop->iteration }} ? 'text-biru' : 'text-abu'">
                            <span class="grid size-6 place-items-center rounded-full border" :class="langkah === {{ $loop->iteration }} ? 'border-biru bg-biru text-white' : 'border-garis'">{{ $loop->iteration }}</span>{{ $l }}
                        </button>
                        @unless ($loop->last)<span class="mx-2 h-px flex-1 bg-garis sm:w-12"></span>@endunless
                    </li>
                @endforeach
            </ol>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-[1fr_400px]">
            <div class="min-w-0">
                <section class="kartu space-y-5" data-langkah="1" x-show="langkah === 1">
                    <div class="flex items-center gap-3 lg:hidden"><img src="{{ $produk['imageURL'] }}" alt="" class="size-14 rounded-lg object-cover"><p><span class="block text-xl font-semibold">{{ $produk['name'] }}</span><span class="kecil">{{ $produk['satuan'] }}</span></p></div>
                    <h2 class="judul-3">Spesifikasi</h2>
                    <p class="text-sm text-abu">{{ $produk['description'] }}</p>
                    @if ($banner)
                        <div class="grid max-w-sm grid-cols-2 gap-4">
                            @foreach (['panjang' => 'Panjang (m)', 'lebar' => 'Lebar (m)'] as $n => $l)<div><label class="label" for="{{ $n }}">{{ $l }}</label><input class="isian" type="number" id="{{ $n }}" name="specs[{{ $n }}]" x-model.number="{{ $n }}" min="0.5" max="50" step="0.1" required></div>@endforeach
                        </div>
                    @endif
                    @foreach ($produk['options'] as $grup => $daftar)
                        <fieldset><legend class="label">{{ $grup }}</legend>
                            <div class="segmen">@foreach ($daftar as $label => $tambah)<label><input type="radio" class="sr-only" name="specs[{{ $grup }}]" value="{{ $label }}" x-model="opsi[@js($grup)]" required>{{ $label }}</label>@endforeach</div>
                        </fieldset>
                    @endforeach
                    <div><label class="label" for="jumlah">Jumlah {{ $produk['unit'] }}</label>
                        <div class="flex h-12 w-44 rounded-xl border border-garis-input">
                            <button type="button" class="grid w-12 cursor-pointer place-items-center text-biru disabled:opacity-40" @click="jumlah = Math.max(1, jumlah - 1)" :disabled="jumlah <= 1" aria-label="Kurangi jumlah"><x-ps-minus class="size-5" /></button>
                            <input id="jumlah" name="quantity" type="number" min="1" max="10000" step="1" required x-model.number="jumlah" class="w-full min-w-0 border-x border-y-0 border-garis text-center [appearance:textfield]">
                            <button type="button" class="grid w-12 cursor-pointer place-items-center text-biru" @click="jumlah = (jumlah || 0) + 1" aria-label="Tambah jumlah"><x-ps-plus class="size-5" /></button>
                        </div>
                    </div>
                    <div><label class="label" for="catatan">Catatan (opsional)</label><textarea id="catatan" name="notes" maxlength="500" x-model="catatan" placeholder="Tulis ukuran, warna, atau teks yang wajib ada" class="isian min-h-30"></textarea><p class="kecil mt-1.5" x-text="`Opsional · ${catatan.length}/500 karakter`">Opsional · maks 500 karakter</p></div>
                </section>

                <section class="kartu space-y-5" data-langkah="2" x-show="langkah === 2" x-cloak>
                    <h2 class="judul-3">Desain</h2>
                    <div class="grid gap-4 sm:grid-cols-2" role="radiogroup" aria-label="Layanan desain">
                        <label class="pilihan"><input type="radio" name="designService" value="self" class="size-5 accent-biru" :checked="!dibantu" @change="dibantu = false"><x-ps-upload /><span>Saya punya desain<span class="kecil block">Unggah file siap cetak</span></span></label>
                        @if ($produk['designFee'])<label class="pilihan"><input type="radio" name="designService" value="assisted" class="size-5 accent-biru" :checked="dibantu" @change="dibantu = true"><x-ps-pen-tool /><span>Bantu buatkan desain<span class="kecil block">+ biaya jasa desain @rupiah($produk['designFee'])</span></span></label>@endif
                    </div>
                    <fieldset x-show="!dibantu" :disabled="dibantu"><x-dropzone name="file" label="File desain" :format="['pdf', 'cdr', 'ai', 'psd', 'png', 'jpg']" :maks="50" /><x-galat nama="file" /></fieldset>
                    @if ($produk['designFee'])
                        <fieldset x-show="dibantu" :disabled="!dibantu" class="space-y-5">
                            <div><label class="label" for="brief">Brief desain</label><textarea id="brief" name="brief[description]" required maxlength="500" x-model="brief" placeholder="Teks yang dicantumkan, warna, dan gaya" class="isian min-h-30"></textarea><p class="kecil mt-1.5" x-text="`${brief.length}/500 karakter`">Maks 500 karakter</p><x-galat nama="brief.description" /></div>
                            @unless ($banner)<div><label class="label" for="ukuran-desain">Ukuran desain</label><input id="ukuran-desain" name="brief[ukuran]" required maxlength="50" x-model="ukuranDesain" placeholder="Contoh: 5 × 5 cm" class="isian"></div>@endunless
                            <x-dropzone name="reference" label="Referensi gambar (opsional)" :format="['pdf', 'cdr', 'ai', 'psd', 'png', 'jpg']" :maks="50" />
                            <x-info>Desainer akan mengirim estimasi selesai setelah pembayaran diverifikasi.</x-info>
                        </fieldset>
                    @endif
                </section>

                <div class="space-y-4" x-show="langkah === 3" x-cloak>
                    <section class="kartu"><div class="flex items-center justify-between"><h2 class="judul-3">Spesifikasi</h2><button type="button" class="tombol tombol-teks" @click="ke(1)" aria-label="Ubah spesifikasi">Ubah</button></div><p class="mt-2 text-sm" x-text="ringkasan"></p><p class="mt-1 text-sm break-words text-abu" x-show="catatan" x-text="`Catatan: ${catatan}`"></p></section>
                    <section class="kartu"><div class="flex items-center justify-between"><h2 class="judul-3">Desain</h2><button type="button" class="tombol tombol-teks" @click="ke(2)" aria-label="Ubah desain">Ubah</button></div><p class="mt-2" x-text="dibantu ? 'Dibantu desain' : 'Desain sendiri'"></p><p class="mt-1 text-sm break-words text-abu" x-text="dibantu ? `“${brief}”` : file"></p></section>
                </div>
            </div>

            <aside class="space-y-4">
                <div class="kartu hidden lg:block" x-show="langkah < 3">
                    <div class="flex items-center gap-3 border-b border-garis pb-4"><img src="{{ $produk['imageURL'] }}" alt="" class="size-14 rounded-lg object-cover"><p><span class="block text-xl font-semibold">{{ $produk['name'] }}</span><span class="kecil">{{ $produk['satuan'] }}</span></p></div>
                    <p class="kecil mt-4">Estimasi</p><p class="text-xl font-semibold tabular-nums" aria-live="polite" x-text="estimasi ? $rupiah(estimasi.total) : 'Lengkapi ukuran dan jumlah'"></p>
                    <button class="tombol tombol-utama mt-4 min-h-13 w-full">Lanjut</button>
                </div>
                <div x-show="langkah === 3" x-cloak class="space-y-4">
                    <dl class="kartu text-sm tabular-nums">
                        <div class="flex justify-between py-1.5"><dt class="text-abu">Cetak dan opsi</dt><dd x-text="$rupiah(estimasi?.cetak ?? 0)"></dd></div>
                        <div class="flex justify-between py-1.5" x-show="dibantu"><dt class="text-abu">Jasa desain</dt><dd x-text="$rupiah(estimasi?.desain ?? 0)"></dd></div>
                        <div class="mt-2 flex justify-between border-t border-garis pt-3 text-xl font-semibold"><dt>Perkiraan total</dt><dd x-text="$rupiah(estimasi?.total ?? 0)"></dd></div>
                    </dl>
                    <x-info>Harga final dikonfirmasi Admin. Spesifikasi non-standar akan mendapat penawaran harga khusus.</x-info>
                    <x-hasil-aksi />
                    <button class="tombol tombol-utama hidden min-h-13 w-full lg:flex" :disabled="mengirim">Kirim Pesanan</button>
                </div>
            </aside>
        </div>

        <div class="fixed inset-x-0 bottom-0 z-10 flex items-center justify-between gap-4 border-t border-garis bg-white p-4 lg:hidden">
            <p x-show="langkah < 3"><span class="kecil block">Estimasi</span><span class="text-xl font-semibold tabular-nums" x-text="estimasi ? $rupiah(estimasi.total) : '—'"></span></p>
            <button class="tombol tombol-utama min-h-13" x-show="langkah < 3">Lanjut</button>
            <button class="tombol tombol-utama min-h-13 w-full" x-show="langkah === 3" x-cloak :disabled="mengirim">Kirim Pesanan</button>
        </div>
    </form>
</x-layouts.customer>
