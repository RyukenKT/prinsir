@php($staf = $pengguna['Staf'] ?? [])
<x-filament-panels::page>
    <div><button type="button" class="tombol tombol-utama" onclick="document.getElementById('akun-baru').showModal()">Tambah Designer<x-ps-plus /></button></div>
    @foreach ($pengguna as $grup => $isi)
        <section class="kartu overflow-x-auto"><h2 class="judul-3 mb-2">{{ $grup }}</h2><table class="tabel"><thead><tr><th scope="col">Nama</th><th scope="col">Email</th><th scope="col">WhatsApp</th><th scope="col">Peran</th><th scope="col">Aktif</th>@if ($grup === 'Staf')<th scope="col"><span class="sr-only">Aksi</span></th>@endif</tr></thead><tbody>@foreach ($isi as $u)<tr><td class="font-medium">{{ $u->name }}</td><td class="text-abu">{{ $u->email }}</td><td class="whitespace-nowrap text-abu">{{ $u->phone }}</td><td>{{ ucfirst($u->role) }}</td><td>{{ $u->isActive ? 'Ya' : 'Tidak' }}</td>@if ($grup === 'Staf')<td class="text-right"><button type="button" class="tombol tombol-teks" onclick="document.getElementById('akun-{{ $u->userId }}').showModal()" aria-label="Edit {{ $u->name }}"><x-ps-pencil /></button></td>@endif</tr>@endforeach</tbody></table></section>
    @endforeach
    @foreach ([...$staf, null] as $u)
        @php($id = $u?->userId ?? 'baru')
        <x-dialog id="akun-{{ $id }}" :judul="$u ? 'Edit '.$u->name : 'Tambah akun Designer'"><form method="post" action="{{ route('admin.aksi.pengguna') }}" x-data="formAksi" @submit.prevent="kirim" class="space-y-4">
            @if ($u)<input type="hidden" name="userId" value="{{ $u->userId }}">@endif
            <div><label class="label" for="nama-{{ $id }}">Nama lengkap</label><input id="nama-{{ $id }}" name="name" required maxlength="100" value="{{ $u?->name }}" class="isian"><x-galat nama="name" /></div>
            <div><label class="label" for="email-{{ $id }}">Email</label><input id="email-{{ $id }}" name="email" type="email" required maxlength="100" value="{{ $u?->email }}" class="isian"><x-galat nama="email" /></div>
            @unless ($u)<div><label class="label" for="password-baru">Password awal</label><input id="password-baru" name="password" type="password" required minlength="8" autocomplete="new-password" class="isian"><x-galat nama="password" /></div>@endunless
            <label class="flex min-h-11 items-center gap-3 text-sm"><input type="checkbox" name="isActive" value="1" @checked($u?->isActive ?? true) class="size-5 accent-biru">Akun aktif</label><x-galat nama="isActive" />
            <x-hasil-aksi /><div class="flex flex-wrap justify-end gap-2"><button type="button" class="tombol tombol-garis" onclick="this.closest('dialog').close()">Batal</button><button class="tombol tombol-utama" :disabled="mengirim">Simpan</button></div></form></x-dialog>
    @endforeach
</x-filament-panels::page>
