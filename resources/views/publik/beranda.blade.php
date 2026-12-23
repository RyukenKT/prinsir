@php
    $menu = [['#beranda', 'Beranda'], ['#produk', 'Produk'], ['#cara-pesan', 'Cara Pesan'], ['#kontak', 'Kontak']];
    $kartu = [
        ['Jasa Desain', 'Isi brief, desainer yang buat', 'pen-tool', null, '-12deg', '56px'],
        ['Banner', 'Flexi 280/340 gsm, per m²', null, '/img/hero-card-banner.jpg', '-6deg', '20px'],
        ['Stiker', 'Vinyl, chromo, transparan', null, '/img/hero-card-sticker.jpg', '0deg', '0px'],
        ['Print Kertas', 'A4, F4, A3 · HVS 70/80 gsm', null, '/img/hero-card-print.jpg', '6deg', '20px'],
        ['Lacak Pesanan', 'Status real-time sampai siap diambil', 'map-pin', null, '12deg', '56px'],
    ];
    $langkah = [
        ['clipboard-list', 'Pilih produk & spesifikasi', 'Ukuran, bahan, jumlah, dan finishing diisi dalam satu form. Estimasi harga muncul saat opsi dipilih.'],
        ['upload', 'Unggah desain atau isi brief', 'Punya file? Unggah PDF, CDR, AI, PSD, PNG, atau JPG. Belum punya? Tulis brief, desainer toko yang membuatkan.'],
        ['credit-card', 'Bayar & unggah bukti transfer', 'Transfer penuh paling lambat 24 jam setelah harga dikonfirmasi, lalu unggah buktinya di halaman pesanan.'],
        ['map-pin', 'Pantau status, ambil di toko', 'Setiap perubahan status masuk ke notifikasi. Datang ke toko saat pesanan berstatus Siap Diambil.'],
    ];
    $unggul = [
        ['activity', 'Status real-time', 'Semua tahap pesanan tampil di timeline, lengkap dengan waktu dan siapa yang mengubahnya.'],
        ['layers', 'Revisi tercatat per versi', 'Setiap desain diberi nomor v1, v2, v3 beserta catatan revisimu, jadi file yang dicetak tidak tertukar. Kuota revisi 3 kali.'],
        ['calendar-clock', 'Estimasi desain jelas', 'Desainer mengisi tanggal selesai sebelum mengunggah hasil. Kamu tahu kapan desain siap dicek.'],
    ];
    $keKatalog = route('katalog');
@endphp
<x-layouts.dasar>
    <div id="beranda" class="permukaan-biru overflow-hidden">
        <header class="mx-auto flex max-w-[1312px] items-center justify-between gap-3 px-4 py-6">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-xl font-semibold"><x-ps-printer class="size-6" />printsir</a>
            <nav aria-label="Utama" class="hidden rounded-full border border-white/15 bg-white/10 px-4 lg:flex">
                @foreach ($menu as [$url, $label])<a href="{{ $url }}" class="px-4 py-3 text-sm uppercase decoration-lime decoration-2 underline-offset-8 hover:underline {{ $loop->first ? 'underline' : '' }}">{{ $label }}</a>@endforeach
            </nav>
            <div class="flex gap-2">
                @auth
                    <a href="{{ auth()->user()->beranda() }}" class="tombol tombol-lime">Buka aplikasi</a>
                @else
                    <a href="{{ route('login') }}" class="tombol tombol-garis-lime px-4 sm:px-6">Masuk</a>
                    <a href="{{ route('daftar') }}" class="tombol tombol-lime px-4 sm:px-6">Daftar</a>
                @endauth
            </div>
        </header>

        <div id="isi">
            <section class="px-4 pt-8 text-center">
                <p class="text-lg text-lime uppercase lg:text-[1.75rem]">Pesan online · ambil di toko</p>
                <h1 class="display mt-5 text-[4rem] text-lime md:text-[7rem] xl:text-[12rem]">cetak tanpa ribet.</h1>
                <p class="mx-auto mt-8 max-w-[560px]">Pesan banner, stiker, dan print dokumen secara online. Unggah desain, setujui revisi, dan cek status pesananmu tanpa chat bolak-balik.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ route('login') }}" class="tombol tombol-lime">Mulai Pesan<x-ps-arrow-up-right /></a>
                    <a href="#cara-pesan" class="tombol tombol-garis-lime">Lihat Cara Pesan</a>
                </div>
                <div class="relative mx-auto mt-16 max-w-[1240px]">
                    <span class="lencana absolute -top-8 left-[2%] hidden bg-lime px-4 py-2 font-normal text-biru uppercase lg:inline-flex">Desain v2 disetujui</span>
                    <span class="lencana absolute -top-6 right-[4%] hidden bg-white px-4 py-2 font-normal text-biru uppercase lg:inline-flex">Siap diambil</span>
                    <ul class="flex snap-x gap-4 overflow-x-auto px-1 pb-4 text-left lg:h-[340px] lg:justify-center lg:gap-0 lg:overflow-visible lg:pb-0" aria-label="Layanan">
                        @foreach ($kartu as [$nama, $ket, $ikon, $foto, $putar, $turun])
                            @php($gaya = match ($nama) { 'Stiker' => 'bg-lime text-biru lg:z-[5]', 'Lacak Pesanan' => 'border border-lime bg-biru text-lime', default => 'bg-white text-tinta' })
                            <li class="flex h-72 w-60 shrink-0 snap-center flex-col rounded-3xl p-4 kartu-hero lg:h-96 lg:w-[270px] lg:-mx-3 {{ $gaya }}" style="--putar:{{ $putar }};--turun:{{ $turun }}">
                                <h2 class="text-2xl font-semibold">{{ $nama }}</h2>
                                <p class="text-sm {{ $nama === 'Lacak Pesanan' ? 'text-white' : ($nama === 'Stiker' ? '' : 'text-abu') }}">{{ $ket }}</p>
                                @if ($nama === 'Stiker')<a href="{{ $keKatalog }}" class="tombol tombol-utama tombol-kecil mt-3 self-start">Pesan Stiker<x-ps-arrow-up-right /></a>@endif
                                @if ($foto)
                                    <img src="{{ $foto }}" alt="" class="mt-3 min-h-0 w-full flex-1 rounded-xl object-cover {{ $nama === 'Stiker' ? '' : 'grayscale' }}">
                                @elseif ($nama === 'Lacak Pesanan')
                                    <div class="mt-4 rounded-xl border border-lime/60 p-3 text-white"><span class="kode">PS-261204-003</span><br><span class="lencana nada-sukses mt-2"><x-ps-check-circle />Siap Diambil</span></div>
                                @else
                                    <div class="mt-3 grid min-h-0 flex-1 place-items-center rounded-xl bg-tint text-biru">@svg("ps-$ikon", 'size-10')</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section id="cara-pesan" class="relative z-10 mx-auto max-w-[1312px] scroll-mt-4 px-4 py-16 lg:py-24">
                <p class="text-sm text-lime uppercase">Cara pesan</p>
                <h2 class="mt-2 text-[2rem]/tight font-semibold tracking-[-.04em] lg:text-5xl">4 langkah, tanpa chat bolak-balik</h2>
                <ol class="mt-10 grid gap-4 md:grid-cols-2 xl:grid-cols-4 xl:gap-16">
                    @foreach ($langkah as [$ikon, $judul, $isi])
                        @php($lime = $loop->iteration === 2) @php($garis = $loop->last)
                        <li class="relative rounded-3xl p-6 {{ $lime ? 'bg-lime text-biru' : ($garis ? 'border border-lime bg-biru' : 'bg-white text-tinta') }}">
                            <div class="flex items-center justify-between"><span class="text-4xl font-semibold {{ $garis ? 'text-lime' : 'text-biru' }}">0{{ $loop->iteration }}</span><span class="grid size-12 place-items-center rounded-full {{ $garis ? 'border border-lime text-lime' : ($lime ? 'bg-white text-biru' : 'bg-tint text-biru') }}">@svg("ps-$ikon", 'size-6')</span></div>
                            <h3 class="mt-3 text-xl font-semibold {{ $garis ? 'text-lime' : '' }}">{{ $judul }}</h3>
                            <p class="mt-3 text-sm {{ $lime || $garis ? '' : 'text-abu' }}">{{ $isi }}</p>
                            @unless ($garis)<span class="absolute top-1/2 -right-[52px] hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-lime text-biru xl:grid"><x-ps-arrow-right class="size-5" /></span>@endunless
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>

    <main>
    <section class="mx-auto max-w-[1312px] px-4 py-16 lg:py-24">
        <p class="text-sm text-biru uppercase">Keunggulan</p>
        <h2 class="mt-2 text-[2rem]/tight font-semibold tracking-[-.04em] lg:text-5xl">Satu halaman pesanan, semua tercatat</h2>
        <div class="mt-10 grid gap-10 md:grid-cols-3">
            @foreach ($unggul as [$ikon, $judul, $isi])
                <div><span class="grid size-14 place-items-center rounded-full bg-tint text-biru">@svg("ps-$ikon", 'size-6')</span><h3 class="judul-3 mt-4">{{ $judul }}</h3><p class="mt-2 text-abu">{{ $isi }}</p></div>
            @endforeach
        </div>
    </section>

    <section id="produk" class="bg-kanvas py-16 lg:py-24">
        <div class="mx-auto max-w-[1312px] px-4">
            <p class="text-sm text-biru uppercase">Produk</p>
            <h2 class="mt-2 text-[2rem]/tight font-semibold tracking-[-.04em] lg:text-5xl">Produk yang sering dipesan</h2>
            <ul class="mt-10 grid grid-cols-2 gap-4 lg:grid-cols-4 lg:gap-6">@foreach ($katalog as $k)<x-kartu-produk :produk="$k" :url="$keKatalog" />@endforeach</ul>
            <p class="mt-10 text-center"><a href="{{ $keKatalog }}" class="tombol tombol-garis">Lihat Semua Produk<x-ps-arrow-right /></a></p>
        </div>
    </section>

    <section class="mx-auto max-w-[1312px] px-4 py-16 lg:py-24">
        <div class="permukaan-biru rounded-3xl px-4 py-20 text-center lg:py-28">
            <h2 class="display text-[3.5rem] text-lime md:text-[5rem] xl:text-[7rem]">siap cetak hari ini?</h2>
            <p class="mx-auto mt-8 max-w-md">Buat akun gratis, lalu pesan dari HP. Spesifikasi, file, revisi, dan pembayaran ada di satu halaman.</p>
            <a href="{{ route('login') }}" class="tombol tombol-lime mt-8">Mulai Pesan<x-ps-arrow-up-right /></a>
        </div>
    </section>
    </main>

    <footer id="kontak" class="bg-biru text-white permukaan-biru bg-none!">
        <div class="mx-auto max-w-[1312px] px-4 py-16">
            <div class="flex flex-wrap justify-between gap-10">
                <div><p class="text-3xl font-semibold">printsir</p><p class="mt-2 text-lg text-lime uppercase lg:text-2xl">Buka {{ $toko['jam'] }}</p><p class="mt-2 text-sm">Surakarta · Pengambilan barang di toko</p></div>
                <div class="flex flex-wrap gap-x-16 gap-y-8 text-sm">
                    @foreach (['Jelajahi' => [['#produk', 'Produk'], ['#cara-pesan', 'Cara Pesan'], [route('pesanan.index'), 'Lacak Pesanan']], 'Akun' => [[route('login'), 'Masuk'], [route('daftar'), 'Daftar']], 'Kontak' => [[route('chat'), 'Live Chat']]] as $grup => $tautan)
                        <div><p class="mb-1 text-lime uppercase">{{ $grup }}</p>@foreach ($tautan as [$url, $label])<a href="{{ $url }}" class="flex min-h-11 items-center hover:underline">{{ $label }}</a>@endforeach</div>
                    @endforeach
                </div>
            </div>
            <div class="mt-10 border-t border-white/15 pt-6 text-xs">
                <p>© 2026 PrintSir</p>
                <details class="mt-2"><summary class="cursor-pointer py-2">Kredit foto</summary><ul class="mt-1 space-y-1">@foreach (json_decode(file_get_contents(public_path('img/credits.json')), true)['photos'] as $f)<li><a class="underline" href="{{ $f['page'] }}" rel="noopener">{{ $f['alt'] }}</a> oleh {{ $f['by'] }}, <a class="underline" href="{{ $f['licenceUrl'] }}" rel="noopener license">{{ $f['licence'] }}</a>, dipotong</li>@endforeach</ul></details>
            </div>
        </div>
    </footer>
</x-layouts.dasar>
