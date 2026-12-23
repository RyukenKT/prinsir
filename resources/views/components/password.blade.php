@props(['salah' => null])
<div x-data="{ lihat: false }">
    <label class="label" for="password">Password</label>
    <div class="relative">
        <input id="password" name="password" :type="lihat ? 'text' : 'password'" type="password" required placeholder="Masukkan password" class="isian pr-12" {{ $attributes }} @if ($salah) aria-invalid="true" aria-describedby="salah-password" @endif>
        <button type="button" @click="lihat = !lihat" class="absolute inset-y-0 right-1 grid w-11 cursor-pointer place-items-center text-abu" :aria-label="lihat ? 'Sembunyikan password' : 'Tampilkan password'" aria-label="Tampilkan password"><x-ps-eye class="size-5" x-show="!lihat" /><x-ps-eye-off class="size-5" x-show="lihat" x-cloak /></button>
    </div>
    @if ($salah)<p id="salah-password" class="galat flex items-center gap-1" role="alert"><x-ps-alert-circle class="size-4" />{{ $salah }}</p>@endif
</div>
