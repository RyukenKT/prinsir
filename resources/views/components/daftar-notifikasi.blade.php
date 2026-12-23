@props(['notifikasi'])
<div x-data="{ baru: false }">
    <div class="mb-4 flex gap-2" role="group" aria-label="Filter notifikasi"><button type="button" class="chip cursor-pointer" @click="baru = false" :aria-pressed="!baru">Semua</button><button type="button" class="chip cursor-pointer" @click="baru = true" :aria-pressed="baru">Belum dibaca</button></div>
    <ul class="divide-y divide-garis overflow-hidden rounded-2xl border border-garis bg-white">
        @forelse ($notifikasi as $n)
            <li x-show="!baru || {{ $n['dibaca'] ? 'false' : 'true' }}"><a href="{{ $n['url'] }}" class="flex items-start gap-3 p-4 hover:bg-tint sm:px-6"><span class="grid size-10 shrink-0 place-items-center rounded-full bg-tint text-biru"><x-ps-bell class="size-5" /></span><span class="min-w-0 flex-1"><span class="block {{ $n['dibaca'] ? '' : 'font-semibold' }}">{{ $n['judul'] }}: {{ $n['orderCode'] }}</span><span class="block text-sm text-abu">{{ $n['message'] }}</span><span class="kecil">@waktu($n['createdAt']) WIB</span></span>@unless ($n['dibaca'])<span class="mt-2 size-2 shrink-0 rounded-full bg-biru"><span class="sr-only">Belum dibaca</span></span>@endunless</a></li>
        @empty
            <li class="p-10 text-center text-abu">Belum ada notifikasi.</li>
        @endforelse
    </ul>
</div>
