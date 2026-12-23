<x-filament-panels::page>
    <form method="post" action="{{ route('admin.aksi.pengaturan') }}" x-data="formAksi" @submit.prevent="kirim" class="kartu max-w-2xl space-y-4">
        <h2 class="judul-3">Rekening toko</h2>
        <div class="grid gap-4 sm:grid-cols-3">@foreach (['bank' => 'Bank', 'nomor' => 'Nomor rekening', 'nama' => 'Atas nama'] as $k => $l)<div><label class="label" for="rek-{{ $k }}">{{ $l }}</label><input id="rek-{{ $k }}" name="rekening[{{ $k }}]" required value="{{ $toko['rekening'][$k] }}" class="isian"></div>@endforeach</div>
        <div><p class="label">Batas pembayaran</p><p class="text-sm text-abu">24 jam setelah harga dikonfirmasi (aturan tetap)</p></div>
        <div><label class="label" for="kebijakan">Kebijakan pembatalan</label><textarea id="kebijakan" name="kebijakan" required class="isian min-h-40">{{ implode("\n", $toko['kebijakan']) }}</textarea></div>
        <div><label class="label" for="templat">Templat pesan unggah ulang (opsional)</label><textarea id="templat" name="templatPesan" maxlength="1000" class="isian min-h-24">{{ $toko['templatPesan'] }}</textarea></div>
        <x-hasil-aksi /><button class="tombol tombol-utama" :disabled="mengirim">Simpan Pengaturan</button>
    </form>
</x-filament-panels::page>
