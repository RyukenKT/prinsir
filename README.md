# PrintSir

Pesan cetak online, ambil di toko. Laravel 12, Blade, Tailwind 4, Filament 5, MySQL 8.4.

## Memasang

Perlu PHP 8.2+ dengan ekstensi GD, Composer, Node 20+, dan MySQL 8.4.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
npm run build
```

Isi `DB_PASSWORD` di `.env`, lalu buat database beserta data contoh:

```bash
php artisan printsir:pasang --contoh
```

Perintah itu memasang `database/printsir_v2.sql` ke database baru bernama `DB_DATABASE`. Bila database sudah ada, tidak ada yang diubah. Tanpa `--contoh`, database kosong tanpa akun; buat Admin dengan `php artisan printsir:admin`. Jangan jalankan `php artisan migrate`.

```bash
composer dev
```

Buka http://127.0.0.1:8000. Pakai `composer dev`, bukan `php artisan serve`, karena batas unggah bawaan PHP hanya 2 MB.

## Mencoba tiap peran

Masuk lewat `/masuk`. Password semua akun contoh ada di konstanta `PASSWORD` pada `database/seeders/DatabaseSeeder.php`.

| Email | Peran |
|---|---|
| rina@contoh.test, budi@contoh.test, sari@contoh.test | Customer dengan pesanan di berbagai status |
| dewi@contoh.test | Customer baru |
| dimas@contoh.test | Admin |
| fajar@contoh.test, putri@contoh.test | Designer |

Data contoh ditolak saat `APP_ENV=production`.

## Tes

```bash
npm test
php artisan test
```

Tes membuat ulang database `printsir_v2_test` dan tidak menyentuh `printsir_v2`.

## Sebelum dipakai toko

- Batas unggah: `public/.user.ini` dibaca PHP-FPM. Pada server lain atur `upload_max_filesize=50M` dan `post_max_size=110M`, juga batas di web server (misalnya `client_max_body_size` di Nginx).
- Pakai `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, dan akun MySQL khusus, bukan root.
- Cadangkan database dan `storage/app/private` bersamaan.
- Buat akun Admin dengan `php artisan printsir:admin`.

## Dokumen

- `docs/kontrak-integrasi.md`: route, masukan, dan jawaban
- `docs/kebutuhan-frontend.md`: keputusan terbuka dan hasil uji U01–U21
- `public/img/credits.json`: sumber dan lisensi foto
