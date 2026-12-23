@props(['name', 'label', 'format', 'maks' => null, 'required' => false, 'nonaktif' => null])
@php($ket = strtoupper(implode(', ', $format)).($maks ? " · maks $maks MB" : ''))
<div x-data="dropzone(@js($format), @js($maks))" {{ $attributes }}>
    <span class="label" id="label-{{ $name }}">{{ $label }}</span>
    <label @dragover.prevent="seret = true" @dragleave="seret = false" @drop.prevent="jatuh"
        class="flex min-h-40 flex-col items-center justify-center gap-1 rounded-xl border-[1.5px] border-dashed p-4 text-center has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-biru {{ $nonaktif ? 'cursor-not-allowed opacity-50' : 'cursor-pointer' }}"
        :class="salah ? 'border-galat' : seret ? 'border-biru bg-tint' : 'border-garis-input'">
        <input type="file" name="{{ $name }}" x-ref="input" @change="pilih" class="sr-only" aria-labelledby="label-{{ $name }}" accept="{{ collect($format)->map(fn ($f) => ".$f")->implode(',') }}{{ in_array('jpg', $format) ? ',.jpeg' : '' }}" @required($required) @disabled($nonaktif)>
        <x-ps-upload-cloud class="size-6 text-biru" x-show="!nama && !salah" />
        <x-ps-file-check class="size-6 text-sukses" x-show="nama" x-cloak />
        <x-ps-alert-circle class="size-6 text-galat" x-show="salah" x-cloak />
        <span class="max-w-full break-all" :class="salah && 'text-galat'" x-text="salah || nama || 'Tarik file ke sini atau pilih file'" aria-live="polite">Tarik file ke sini atau pilih file</span>
        <span class="kecil" x-text="nama ? `${ukuran} · siap dikirim, klik untuk mengganti` : @js($nonaktif ?? $ket)">{{ $nonaktif ?? $ket }}</span>
    </label>
</div>
