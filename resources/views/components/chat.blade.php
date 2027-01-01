{{-- Satu percakapan. $pesanan: pilihan kartu pesanan, $dipilih: kartu awal, $tutup: alasan kotak balas ditutup. --}}
@props(['urlPesan', 'urlKirim', 'urlBaca', 'pesanan' => [], 'dipilih' => null, 'kosong' => 'Tanya apa saja soal produk atau pesananmu. Admin membalas di jam layanan 08.00–21.00 WIB.', 'urlOrder', 'tutup' => null])
@php($pilihan = collect($pesanan)->map(fn ($o) => ['orderId' => $o['orderId'], 'orderCode' => $o['orderCode'], 'judul' => $o['judul']])->values())
<div x-data="chat({ urlPesan: @js($urlPesan), urlKirim: @js($urlKirim), urlBaca: @js($urlBaca), order: @js($pilihan->firstWhere('orderId', $dipilih['orderId'] ?? null)) })" {{ $attributes->class('flex min-h-0 flex-col') }}>
    <div x-ref="daftar" class="min-h-0 flex-1 overflow-y-auto p-4 sm:px-6" tabindex="0" role="log" aria-label="Riwayat pesan">
        <p x-show="memuat" class="py-8 text-center text-sm text-abu">Memuat percakapan…</p>
        <p x-show="galatMuat" x-cloak class="info nada-peringatan mb-3"><x-ps-alert-triangle /><span x-text="galatMuat"></span></p>
        <div x-show="!memuat && !pesan.length && !galatMuat" x-cloak class="mx-auto my-10 max-w-sm rounded-2xl border border-garis p-6 text-center">
            <x-ps-inbox class="mx-auto size-8 text-abu" />
            <p class="mt-2">Belum ada percakapan</p><p class="mt-1 text-sm text-abu">{{ $kosong }}</p>
        </div>
        <button type="button" x-show="adaSebelumnya" x-cloak @click="muat(pesan[0].messageId)" class="tombol tombol-teks mx-auto flex">Muat pesan sebelumnya</button>
        <template x-for="(p, i) in pesan" :key="p.messageId">
            <div x-intersect.once="terlihat(p)">
                <p x-show="i === 0 || hari(p.sentAt) !== hari(pesan[i - 1].sentAt)" class="kecil my-3 text-center" x-text="hari(p.sentAt)"></p>
                <div class="mb-3 flex flex-col" :class="p.dariSaya ? 'items-end' : 'items-start'">
                    <div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-sm sm:max-w-[70%]" :class="p.dariSaya ? 'rounded-br bg-biru text-white' : 'rounded-bl bg-kanvas text-tinta'">
                        <template x-if="p.order">
                            <a :href="@js($urlOrder) + '/' + p.order.orderId" class="mb-2 block rounded-lg border px-2.5 py-1.5" :class="p.dariSaya ? 'border-white/40' : 'border-garis bg-white'">
                                <span class="kode block" x-text="p.order.orderCode"></span><span class="text-xs" x-text="p.order.judul"></span>
                            </a>
                        </template>
                        <p class="break-words whitespace-pre-wrap" x-text="p.message"></p>
                        <template x-if="p.attachmentURL"><a :href="p.attachmentURL" target="_blank" rel="noopener"><img :src="p.attachmentURL" alt="Lampiran gambar" class="mt-2 max-h-48 rounded-lg"></a></template>
                        <p x-show="p.lampiran" class="mt-1 flex items-center gap-1 text-xs"><x-ps-image class="size-4" /><span x-text="p.lampiran?.name"></span></p>
                    </div>
                    <p class="kecil mt-1" x-show="!p.keadaan"><span x-text="p.dariSaya ? 'Anda' : p.pengirim"></span> · <span x-text="waktu(p.sentAt)"></span> WIB</p>
                    <p class="kecil mt-1" x-show="p.keadaan === 'mengirim'">Mengirim…</p>
                    <p class="galat text-right" x-show="p.keadaan === 'gagal'" role="alert"><span x-text="`Belum terkirim. ${p.sebab}`"></span> <button type="button" class="min-h-6 cursor-pointer px-1 font-semibold underline" @click="kirim(p.messageId)">Coba lagi</button></p>
                </div>
            </div>
        </template>
    </div>
    @if ($tutup)<x-info nada="netral" ikon="ps-lock" class="m-3">{{ $tutup }}</x-info>@else
    <form @submit.prevent="tulis" class="border-t border-garis p-3 sm:px-6">
        @if ($pilihan->isNotEmpty())
            <label class="mb-2 flex items-center gap-2 text-xs text-abu"><span class="shrink-0">Lampirkan pesanan</span>
                <select class="min-h-11 min-w-0 flex-1 rounded-full border border-garis-input bg-white px-3 text-sm text-tinta" :value="order?.orderId ?? ''" @change="order = @js($pilihan).find((o) => o.orderId === $event.target.value) ?? null">
                    <option value="">Tanpa pesanan</option>
                    @foreach ($pilihan as $o)<option value="{{ $o['orderId'] }}" @selected($o['orderId'] === ($dipilih['orderId'] ?? null))>{{ $o['orderCode'] }} · {{ $o['judul'] }}</option>@endforeach
                </select>
            </label>
        @endif
        <p x-show="lampiran" x-cloak class="mb-2 flex items-center gap-2 text-xs"><x-ps-image class="size-4" /><span class="truncate" x-text="lampiran?.name"></span><button type="button" class="cursor-pointer p-2" @click="lampiran = null" aria-label="Hapus lampiran"><x-ps-x class="size-4" /></button></p>
        <p x-show="galatLampiran" x-cloak class="galat mb-2" x-text="galatLampiran" role="alert"></p>
        <div class="flex items-center gap-2">
            <div class="flex min-h-12 min-w-0 flex-1 items-center rounded-xl border border-garis-input has-[input[type=text]:focus]:outline-2 has-[input[type=text]:focus]:outline-biru">
                <label class="grid size-11 shrink-0 cursor-pointer place-items-center text-abu has-focus-visible:outline-2"><x-ps-paperclip class="size-5" /><span class="sr-only">Lampirkan gambar</span><input type="file" accept=".png,.jpg,.jpeg" class="sr-only" @change="pilihLampiran"></label>
                <input type="text" x-model="teks" aria-label="Tulis pesan" placeholder="Tulis pesan…" autocomplete="off" class="min-w-0 flex-1 border-0 bg-transparent py-2 pr-3 text-base outline-none! placeholder:text-abu focus:ring-0">
            </div>
            <button class="tombol tombol-utama size-12 shrink-0 p-0" :disabled="!teks.trim()" aria-label="Kirim pesan"><x-ps-send /></button>
        </div>
    </form>
    @endif
</div>
