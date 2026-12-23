@props(['id', 'judul'])
<dialog id="{{ $id }}" class="dialog" aria-labelledby="{{ $id }}-judul">
    <h2 id="{{ $id }}-judul" class="judul-2 mb-4">{{ $judul }}</h2>
    {{ $slot }}
</dialog>
