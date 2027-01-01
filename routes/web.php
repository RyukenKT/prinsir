<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\TokoController;
use App\Models\Notification;
use App\Support\Bacaan;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('publik.beranda', ['katalog' => array_filter(array_map(Bacaan::katalog()->get(...), [0, 4, 5, 2])), 'toko' => Bacaan::toko()]))->name('beranda');

Route::middleware('guest')->group(function () {
    Route::view('/masuk', 'publik.masuk')->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->name('login.kirim');
    Route::view('/daftar', 'publik.daftar')->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:20,1')->name('daftar.kirim');
});
Route::post('/keluar', [AuthController::class, 'keluar'])->middleware('auth')->name('keluar');

Route::middleware('auth')->group(function () {
    Route::get('/berkas/{jenis}/{id}', BerkasController::class)->middleware('signed')->name('berkas');
    Route::get('/notifikasi/{notifikasi}', function (string $notifikasi) {
        $n = Notification::where('userId', auth()->id())->findOrFail($notifikasi);
        $n->readAt || $n->update(['readAt' => now()]);

        // Halaman tujuan memeriksa ulang hak akses.
        return redirect(['admin' => '/admin/pesanan/', 'designer' => '/designer/tugas/', 'customer' => '/pesanan/'][auth()->user()->role].$n->orderId);
    })->name('notifikasi.buka');
});

Route::middleware(['auth', 'peran:customer'])->group(function () {
    Route::controller(CustomerController::class)->group(function () {
        Route::get('/katalog', 'katalog')->name('katalog');
        Route::get('/pesan/{product}', 'buat')->name('pesanan.buat');
        Route::get('/pesanan', 'daftar')->name('pesanan.index');
        Route::get('/pesanan/{order}', 'detail')->name('pesanan.detail');
        Route::get('/chat', 'chat')->name('chat');
        Route::get('/notifikasi', 'notifikasi')->name('notifikasi');
    });
    Route::get('/chat/pesan', [ChatController::class, 'pesan'])->name('chat.pesan');
    Route::post('/chat/pesan', [ChatController::class, 'kirim'])->name('chat.kirim');
    Route::post('/chat/baca', [ChatController::class, 'baca'])->name('chat.baca');

    Route::post('/pesanan', [PesananController::class, 'simpan'])->name('pesanan.simpan');
    Route::post('/pesanan/{order}/file', [PesananController::class, 'file'])->name('pesanan.file');
    Route::post('/pesanan/{order}/harga', [PesananController::class, 'harga'])->name('pesanan.harga');
    Route::post('/pesanan/{order}/pembayaran', [PesananController::class, 'bukti'])->name('pesanan.pembayaran');
    Route::post('/pesanan/{order}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
    Route::post('/pesanan/{order}/desain', [PesananController::class, 'tinjau'])->name('pesanan.desain');
});

Route::middleware(['auth', 'peran:admin'])->prefix('admin/aksi')->name('admin.aksi.')->group(function () {
    Route::get('/chat/{customer}', [ChatController::class, 'pesan'])->name('chat.pesan');
    Route::post('/chat/{customer}', [ChatController::class, 'kirim'])->name('chat.kirim');
    Route::post('/chat/{customer}/baca', [ChatController::class, 'baca'])->name('chat.baca');
    Route::get('/chat-tugas/{order}', [ChatController::class, 'pesan'])->name('chat-tugas.pesan');
    Route::post('/chat-tugas/{order}', [ChatController::class, 'kirim'])->name('chat-tugas.kirim');
    Route::post('/chat-tugas/{order}/baca', [ChatController::class, 'baca'])->name('chat-tugas.baca');
    Route::post('/pesanan/{order}/review', [PesananController::class, 'review'])->name('review');
    Route::post('/pesanan/{order}/pembayaran', [PesananController::class, 'pembayaran'])->name('pembayaran');
    Route::post('/pesanan/{order}/batal', [PesananController::class, 'batal'])->name('batal');
    Route::post('/pesanan/{order}/penugasan', [PesananController::class, 'penugasan'])->name('penugasan');
    Route::post('/pesanan/{order}/desain', [PesananController::class, 'desain'])->name('desain');
    Route::post('/pesanan/{order}/estimasi-jadi', [PesananController::class, 'estimasiJadi'])->name('estimasi-jadi');
    Route::post('/pesanan/{order}/produksi', [PesananController::class, 'produksi'])->name('produksi');
    Route::post('/produk', [TokoController::class, 'produk'])->name('produk');
    Route::post('/pengguna', [TokoController::class, 'pengguna'])->name('pengguna');
    Route::post('/pengaturan', [TokoController::class, 'pengaturan'])->name('pengaturan');
});

Route::middleware(['auth', 'peran:designer'])->prefix('designer/aksi')->name('designer.aksi.')->group(function () {
    Route::get('/chat-tugas/{order}', [ChatController::class, 'pesan'])->name('chat-tugas.pesan');
    Route::post('/chat-tugas/{order}', [ChatController::class, 'kirim'])->name('chat-tugas.kirim');
    Route::post('/chat-tugas/{order}/baca', [ChatController::class, 'baca'])->name('chat-tugas.baca');
    Route::post('/tugas/{order}/estimasi', [PesananController::class, 'estimasi'])->name('estimasi');
    Route::post('/tugas/{order}/versi', [PesananController::class, 'versi'])->name('versi');
});
