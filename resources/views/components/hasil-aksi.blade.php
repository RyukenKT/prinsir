{{-- Progres dan pesan gagal untuk form ber-x-data="formAksi" --}}
<div aria-live="polite" {{ $attributes }}>
    <div x-show="mengirim" x-cloak class="kecil">
        <span x-text="progres && progres < 100 ? `Mengirim ${progres}%` : 'Mengirim…'"></span>
        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-garis"><div class="h-full bg-biru transition-[width]" :style="`width:${progres}%`"></div></div>
    </div>
    <div x-show="pesan" x-cloak class="info nada-galat"><x-ps-alert-circle /><span x-text="pesan"></span></div>
</div>
