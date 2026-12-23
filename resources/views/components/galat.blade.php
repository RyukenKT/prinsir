@props(['nama'])
<p class="galat flex items-center gap-1" id="galat-{{ $nama }}" aria-live="polite" x-show="galat['{{ $nama }}']" x-cloak><x-ps-alert-circle class="size-4 shrink-0" /><span x-text="galat['{{ $nama }}']"></span></p>
