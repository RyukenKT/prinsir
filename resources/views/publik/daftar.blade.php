<x-layouts.auth judul="Buat akun">
    <form method="post" action="{{ route('daftar.kirim') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-5">
        @csrf
        <div><label class="label" for="name">Nama lengkap</label><input id="name" name="name" required maxlength="100" autocomplete="name" placeholder="Contoh: Budi Santoso" class="isian"><x-galat nama="name" /></div>
        <div><label class="label" for="email">Email</label><input id="email" name="email" type="email" required maxlength="100" autocomplete="email" placeholder="nama@email.com" class="isian"><x-galat nama="email" /></div>
        <div><label class="label" for="phone">Nomor WhatsApp</label>
            <div class="flex"><span class="grid place-items-center rounded-l-xl border border-r-0 border-garis-input px-4 text-tinta">+62</span><input id="phone" name="phone" type="tel" inputmode="numeric" required pattern="8[0-9 ]{7,14}" title="Mulai dengan 8, tanpa angka 0 di depan" autocomplete="tel-national" placeholder="812 3456 7890" class="isian min-w-0 rounded-l-none"></div><x-galat nama="phone" /></div>
        <div><x-password minlength="8" autocomplete="new-password" aria-describedby="bantuan-password" /><p id="bantuan-password" class="kecil mt-1.5">Minimal 8 karakter</p><x-galat nama="password" /></div>
        <x-hasil-aksi />
        <button class="tombol tombol-utama min-h-13 w-full" :disabled="mengirim">Daftar</button>
    </form>
    <p class="mt-4 text-center text-sm text-abu">Sudah punya akun? <a href="{{ route('login') }}" class="inline-block py-3 font-medium text-biru hover:underline">Masuk</a></p>
</x-layouts.auth>
