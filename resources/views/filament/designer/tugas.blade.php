<x-filament-panels::page>
    <div class="flex flex-wrap gap-2" role="group" aria-label="Filter tugas">@foreach (['' => 'Semua', 'designing' => 'Dikerjakan', 'admin_design_review' => 'Menunggu review'] as $k => $l)<button type="button" wire:click="$set('status', '{{ $k }}')" class="chip cursor-pointer" aria-pressed="{{ $status === $k ? 'true' : 'false' }}">{{ $l }}</button>@endforeach</div>
    <ul class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($tugas as $o)
            @php($lewat = $o['designEta']?->endOfDay()->isPast() && $o['orderStatus'] === App\Enums\OrderStatus::Designing)
            <x-kartu-tugas :$o wire:key="{{ $o['orderId'] }}"><span><span class="kecil block">Estimasi</span><span class="{{ $lewat || ! $o['designEta'] ? 'text-galat' : '' }}">{{ $o['designEta'] ? $o['designEta']->translatedFormat('j M Y').($lewat ? ' (lewat)' : '') : 'Belum diisi' }}</span></span><span class="text-right"><span class="kecil block">Revisi</span>{{ $o['revisiTerpakai'] }}/3</span></x-kartu-tugas>
        @empty<li class="kartu text-center text-abu md:col-span-2 xl:col-span-3">Belum ada tugas.</li>@endforelse
    </ul>
</x-filament-panels::page>
