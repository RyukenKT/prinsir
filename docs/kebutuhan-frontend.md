# Catatan keputusan dan hasil uji

## Keputusan yang sudah diambil

- D11 (22 Desember 2026, diubah 24 Desember 2026): chat internal Admin–Designer dibangun, satu percakapan per tugas desain, tertutup untuk Customer. Grafik pemasukan tetap fase 2.
- F18 (22 Desember 2026): notifikasi email tetap di fase 2. MVP memakai notifikasi di dalam web.
- D7 (22 Desember 2026): akun Admin dibuat langsung di database dengan `php artisan printsir:admin`. Dari web, Admin hanya bisa menambah Designer. Lupa password ditunda ke fase 2. Email dan nomor tidak diverifikasi. Sesi 2 jam.
- D8 (22 Desember 2026): Customer hanya mendapat preview bertanda air, bukan master. Designer tidak melihat nama, kontak, harga, atau pembayaran. Tautan file berlaku 30–60 menit.
- D9 (22 Desember 2026, diubah 24 Desember 2026): pesanan hanya bisa dibatalkan sebelum dibayar. Customer membatalkan sendiri di detail pesanan (alasan opsional), Admin juga bisa (alasan wajib). Setelah dibayar tidak ada pembatalan dan pengembalian dana di web. Bukti yang terlambat diterima selama pesanan belum dibatalkan.
- D10: Siap Produksi otomatis setelah pembayaran sah atau desain disetujui.

Ini keputusan pengguna yang berbeda dari RULES §3 dan PRD §5.3 (100%, 70%, 0%). Bukti yang sedang diperiksa harus ditolak dulu sebelum pesanan bisa dibatalkan. Tabel `refunds` tetap ada di database, tetapi tidak dipakai.

Perlu diisi toko: harga, rekening, kebijakan, alamat dan lokasi. Perlu ditetapkan: batas ukuran bukti bayar (sekarang mengikuti batas server 50 MB) dan lampiran chat (sementara 10 MB).

Estimasi jadi (24 Desember 2026, permintaan pengguna): diisi Admin di detail pesanan untuk desain sendiri dan jasa desain, disimpan di `orders.estimatedCompletion`, tampil di bawah status pada detail pesanan Customer. Estimasi desain (`designEta`) tetap diisi Designer.

Belum dibuat: notifikasi estimasi desain yang terlewat. Tugasnya tetap ditandai "(lewat)" di layar Designer.

## Beda dari desain

- Halaman detail produk digabung ke langkah 1 form pesanan.
- Pencarian Dashboard di bawah judul, dan Notifikasi menjadi menu samping.
- Edit produk memakai dialog tengah, bukan panel kanan.
- Detail pesanan menautkan ke Live Chat, bukan menanam percakapan di halaman.
- Pengguna dan Pengaturan tidak punya frame desain, jadi tampilannya perlu divalidasi.

## Hasil uji U01–U21

Tes server berjalan di MySQL 8.4 pada database `printsir_v2_test`. Tes browser memakai Chrome tanpa tampilan.

| Kode | Server | Browser |
|---|---|---|
| U01, U02 | Lulus | Daftar berhasil lulus |
| U03, U04, U05, U06 | Lulus | Tautan tiap peran lulus |
| U07, U17 | Lulus: format, isi file, 50 MB per file, 500 MB per pesanan | Unggah 45 MB lulus |
| U08, U09 | Lulus | Lulus, kecuali tolak bukti hanya di server |
| U10, U12, U18 | Lulus | Lulus |
| U11, U20, U21 | Lulus | Hanya tampilan |
| U13 | Masuk tiga peran lulus | Desktop lulus. Ponsel hanya tampilan. |
| U14 | Lulus | Tidak diuji ulang |
| U15 | Lulus | Dua tab lulus |
| U16 | Kanal internal tertutup (D11) | Tidak ada layarnya |
| U19 | Lulus | Hanya tampilan |

Tambahan di server dan browser: pembatalan hanya sebelum bayar dan preview bertanda air.

Tambahan di server: klik ganda, pembuatan pesanan, dan pesan pertama yang dikirim tiga proses bersamaan; pengalihan Designer; tautan file kedaluwarsa.

Belum diuji: Safari, Firefox, ponsel fisik, pembaca layar, banyak pengguna sekaligus, dan data toko asli.
