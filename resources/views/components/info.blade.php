@props(['nada' => 'progres', 'ikon' => 'ps-info'])
<div {{ $attributes->class(['info', "nada-$nada"]) }}>@svg($ikon)<div class="min-w-0">{{ $slot }}</div></div>
