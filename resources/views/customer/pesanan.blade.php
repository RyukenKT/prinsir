<x-layouts.customer judul="Pesanan Saya">
    <h1 class="judul-1">Pesanan Saya</h1>
    @if (! $adaPesanan)
        <div class="kartu mx-auto mt-10 max-w-md text-center"><x-ps-inbox class="mx-auto size-10 text-abu" /><p class="judul-3 mt-3">Belum ada pesanan</p><p class="mt-1 text-sm text-abu">Pilih produk di katalog, atau tanya Admin dulu lewat Live Chat.</p>
            <div class="mt-5 flex flex-wrap justify-center gap-3"><a href="{{ route('katalog') }}" class="tombol tombol-utama">Lihat Katalog</a><a href="{{ route('chat') }}" class="tombol tombol-garis">Live Chat</a></div></div>
    @else
        <nav class="mt-4 flex gap-2 overflow-x-auto p-1" aria-label="Filter pesanan">
            @foreach ([null => 'Semua', 'tindakan' => 'Perlu tindakan', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $f => $label)
                <a class="chip" href="{{ route('pesanan.index', array_filter(['filter' => $f])) }}" aria-current="{{ (string) $filter === (string) $f ? 'true' : 'false' }}">{{ $label }} <span class="tabular-nums">{{ $f ? $jumlah->get($f, 0) : $jumlah->sum() }}</span></a>
            @endforeach
        </nav>
        <ul class="mt-4 grid gap-3 md:grid-cols-2 md:gap-4">
            @forelse ($pesanan as $o)
                <li><a href="{{ route('pesanan.detail', $o['orderId']) }}" class="kartu block h-full hover:border-biru">
                    <span class="flex flex-wrap items-center justify-between gap-2"><span class="kode text-abu">{{ $o['orderCode'] }}</span><x-status :status="$o['orderStatus']" /></span>
                    <span class="mt-3 block">{{ $o['judul'] }}</span>
                    <span class="mt-1 block text-sm text-abu">Ambil di toko · {{ $o['designService'] === 'assisted' ? 'dibantu desain' : 'desain sendiri' }}</span>
                    <span class="mt-3 flex items-center justify-between border-t border-garis pt-3"><span class="kecil">@tanggal($o['createdAt'])</span><span class="tabular-nums">@if ($o['quote'])@rupiah($o['totalPrice'])@else<span class="text-sm text-abu">Harga belum dikonfirmasi</span>@endif</span></span>
                </a></li>
            @empty
                <li class="kartu text-center text-abu md:col-span-2">Tidak ada pesanan di kelompok ini.</li>
            @endforelse
        </ul>
    @endif
</x-layouts.customer>
