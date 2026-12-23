@props(['sisa'])
<div {{ $attributes }}>
    <div class="flex gap-1" aria-hidden="true">@for ($i = 0; $i < 3; $i++)<span class="h-2 flex-1 rounded-full {{ $i < 3 - $sisa ? 'bg-tinta' : 'bg-garis' }}"></span>@endfor</div>
    <p class="mt-1.5 text-sm {{ $sisa ? 'text-abu' : 'text-peringatan' }}">Sisa {{ $sisa }} dari 3 revisi</p>
</div>
