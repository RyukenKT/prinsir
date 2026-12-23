@props(['judul' => 'PrintSir'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $judul === 'PrintSir' ? 'PrintSir · Pesan cetak online' : "$judul · PrintSir" }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body {{ $attributes->class('min-h-screen bg-white font-sans antialiased') }}>
    <a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2">Lewati ke isi</a>
    {{ $slot }}
    @livewireScripts
</body>
</html>
