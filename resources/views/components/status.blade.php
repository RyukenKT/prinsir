@props(['status'])
<span {{ $attributes->class(['lencana', "nada-{$status->nada()}"]) }}>@svg($status->ikon()){{ $status->label() }}</span>
