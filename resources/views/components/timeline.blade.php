@props(['riwayat'])
<ol {{ $attributes }}>
    @foreach ($riwayat as $r)
        @php($akhir = $loop->last)
        <li class="relative flex gap-4 pb-5 last:pb-0" @if ($akhir) aria-current="step" @endif>
            @unless ($akhir)<span class="absolute top-5 bottom-0 left-[7px] w-0.5 bg-garis"></span>@endunless
            <span class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full {{ $akhir ? 'bg-tint ring-1 ring-biru' : 'bg-tinta text-white' }}">
                @if ($akhir)<span class="size-1.5 rounded-full bg-biru"></span>@else<x-ps-check class="size-3" stroke-width="3" />@endif
            </span>
            <div><p class="text-sm">{{ $r['status']->label() }}</p><p class="kecil">@waktu($r['changedAt']) WIB · {{ $r['aktor'] }}</p></div>
        </li>
    @endforeach
</ol>
