@props(['pesanan'])
<div class="overflow-x-auto"><table class="tabel">
    <thead><tr><th scope="col">Kode</th><th scope="col">Customer</th><th scope="col">Produk</th><th scope="col">Status</th><th scope="col" class="text-right!">Total</th><th scope="col">Diperbarui</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
    <tbody>
        @forelse ($pesanan as $o)
            <tr wire:key="{{ $o['orderId'] }}"><td class="kode whitespace-nowrap">{{ $o['orderCode'] }}</td><td class="whitespace-nowrap">{{ $o['customerName'] }}</td><td class="text-abu">{{ $o['judul'] }}</td><td><x-status :status="$o['orderStatus']" class="whitespace-nowrap" /></td><td class="text-right whitespace-nowrap tabular-nums">@rupiah($o['totalPrice'])</td><td class="whitespace-nowrap text-abu">@waktu($o['updatedAt'])</td><td class="text-right"><a href="/admin/pesanan/{{ $o['orderId'] }}" class="tombol tombol-garis tombol-kecil" aria-label="Buka {{ $o['orderCode'] }}">Buka</a></td></tr>
        @empty
            <tr><td colspan="7" class="py-10! text-center text-abu">Tidak ada pesanan yang cocok.</td></tr>
        @endforelse
    </tbody>
</table></div>
