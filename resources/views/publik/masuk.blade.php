<x-layouts.auth judul="Masuk ke PrintSir">
    @if (str_contains(session('url.intended', ''), '/katalog'))<x-info class="mb-5">Masuk dulu untuk melihat semua produk.</x-info>@endif
    <form method="post" action="{{ route('login.kirim') }}" class="space-y-5">
        @csrf
        <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" required autocomplete="username" placeholder="nama@email.com" value="{{ old('email') }}" class="isian"></div>
        <x-password :salah="$errors->first()" autocomplete="current-password" />
        <button class="tombol tombol-utama min-h-13 w-full">Masuk</button>
    </form>
    <p class="mt-4 text-center text-sm text-abu">Belum punya akun? <a href="{{ route('daftar') }}" class="inline-block py-3 font-medium text-biru hover:underline">Daftar</a></p>
</x-layouts.auth>
