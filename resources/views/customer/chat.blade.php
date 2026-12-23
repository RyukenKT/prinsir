<x-layouts.customer judul="Live Chat" kanvas>
    <div class="kartu -mx-4 -my-6 flex h-[calc(100dvh-9.5rem)] min-h-96 flex-col overflow-hidden rounded-none border-x-0 p-0! sm:mx-0 sm:my-0 sm:h-[calc(100dvh-11rem)] sm:rounded-2xl sm:border-x">
        <div class="border-b border-garis px-4 py-3 sm:px-6"><h1 class="judul-3">Chat dengan Admin</h1><p class="kecil">Jam layanan 08.00–21.00 WIB. Pesan di luar jam itu tetap terkirim.</p></div>
        <x-chat class="flex-1" :url-pesan="route('chat.pesan')" :url-kirim="route('chat.kirim')" :url-baca="route('chat.baca')" :pesanan="$pesanan" :$dipilih :url-order="url('/pesanan')" />
    </div>
</x-layouts.customer>
