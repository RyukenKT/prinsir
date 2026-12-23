<?php

namespace Database\Seeders;

use App\Enums\OrderStatus as S;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\User;
use App\Services\Pesanan;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Data contoh khusus pengembangan. Bukan tarif, rekening, atau identitas toko.
 * Pesanan dijalankan lewat Services\Pesanan, jadi riwayat, notifikasi, dan trigger ikut teruji.
 */
class DatabaseSeeder extends Seeder
{
    const PASSWORD = 'printsir-contoh';

    private Pesanan $layanan;

    private User $admin;

    private CarbonImmutable $jam;

    public function run(Pesanan $layanan): void
    {
        throw_if(app()->isProduction(), RuntimeException::class, 'Data contoh tidak boleh dipakai di production.');
        $this->layanan = $layanan;
        try {
            $this->akun();
            $this->katalog();
            $this->toko();
            $this->pesanan();
            $this->chat();
            Notification::where('createdAt', '<', today()->subDays(2))->update(['readAt' => now()]);
        } finally {
            Carbon::setTestNow();
        }
    }

    private function akun(): void
    {
        foreach ([
            ['u-rina', 'Rina Maharani', 'customer'], ['u-budi', 'Budi Santoso', 'customer'], ['u-sari', 'Sari Wulandari', 'customer'], ['u-dewi', 'Dewi Anggraini', 'customer'],
            ['u-dimas', 'Dimas Prasetyo', 'admin'], ['u-fajar', 'Fajar Nugroho', 'designer'], ['u-putri', 'Putri Lestari', 'designer'],
        ] as $i => [$id, $nama, $peran]) {
            User::forceCreate(['userId' => $id, 'name' => $nama, 'email' => Str::after($id, 'u-').'@contoh.test', 'role' => $peran, 'phone' => '+6281200000'.sprintf('%03d', $i + 1), 'password' => self::PASSWORD, 'isActive' => true]);
        }
        $this->admin = User::find('u-dimas');
    }

    private function katalog(): void
    {
        foreach ([
            ['print', 'Print Kertas', 'print', 'lembar', 'Cetak dokumen, tugas, dan formulir di kertas HVS.', 1000, null, 'hero-card-print.jpg', [
                'Ukuran' => ['A4' => 0, 'F4' => 200, 'A3' => 1000], 'Kertas' => ['HVS 70 gsm' => 0, 'HVS 80 gsm' => 100],
                'Warna' => ['Hitam-putih' => 0, 'Berwarna' => 500], 'Sisi cetak' => ['1 sisi' => 0, '2 sisi' => 500],
            ]],
            ['stiker', 'Stiker', 'stiker', 'lembar', 'Stiker label kemasan, logo, dan segel dalam lembaran.', 8000, 50000, 'photo-f66521750-500.jpg', [
                'Ukuran' => ['A4' => 0, 'A3+' => 7000], 'Bahan' => ['Vinyl' => 0, 'Chromo' => 0, 'Transparan' => 2000],
                'Laminasi' => ['Tanpa' => 0, 'Doff' => 1000, 'Glossy' => 1000], 'Potong' => ['Tanpa' => 0, 'Kiss-cut' => 1500],
            ]],
            ['banner', 'Banner', 'banner', 'm²', 'Banner promo dan spanduk acara, siap pasang.', 25000, 50000, 'card-banner-3x1.jpg', [
                'Bahan' => ['Flexi 280 gsm' => 0, 'Flexi 340 gsm' => 5000], 'Finishing' => ['Tanpa' => 0, 'Mata ayam' => 0, 'Selongsong' => 0],
            ]],
        ] as $i => [$id, $nama, $kategori, $unit, $ket, $harga, $jasa, $foto, $opsi]) {
            Product::create(['productId' => $id, 'name' => $nama, 'category' => $kategori, 'unit' => $unit, 'description' => $ket, 'basePrice' => $harga, 'designFee' => $jasa, 'imageURL' => "/img/$foto", 'isAvailable' => true, 'createdAt' => now()->subDays(30 - $i)]);
            foreach ($opsi as $grup => $daftar) {
                foreach ($daftar as $label => $tambahan) {
                    ProductOption::create(['productId' => $id, 'optionGroup' => $grup, 'label' => $label, 'extraPrice' => $tambahan]);
                }
            }
        }
    }

    private function toko(): void
    {
        DB::table('store_settings')->insert(['settingKey' => 'toko', 'updatedBy' => 'u-dimas', 'settingValue' => json_encode([
            'nama' => 'PrintSir Surakarta', 'rekening' => ['bank' => 'Bank Contoh', 'nomor' => '0000000000', 'nama' => 'PrintSir'],
        ])]);
    }

    /** Hari ke-6 adalah hari ini, jadi data contoh selalu terlihat baru. */
    private function pesanan(): void
    {
        $stiker = ['Ukuran' => 'A3+', 'Bahan' => 'Vinyl', 'Laminasi' => 'Doff', 'Potong' => 'Kiss-cut'];
        $print = ['Ukuran' => 'A4', 'Kertas' => 'HVS 80 gsm', 'Warna' => 'Berwarna', 'Sisi cetak' => '1 sisi'];
        $banner = fn ($p) => ['panjang' => $p, 'lebar' => 1, 'Bahan' => 'Flexi 280 gsm', 'Finishing' => 'Mata ayam'];
        $rina = ["Label katering 'Dapur Rina', nuansa hijau segar, logo daun, teks: Halal · Sehat · Enak", '5 × 5 cm', 'photo-f66521752-500.jpg'];
        $senja = ['Logo Kopi Senja, coklat tua dan krem, latar polos.', 'Ø 5 cm', null];
        $revisi = 'Logo terlalu kecil, warna hijau kurang terang.';

        // hari, nomor, jam, customer, produk, jumlah, specs, file atau brief, status akhir, sisanya
        foreach ([
            [1, 7, '09:00', 'u-rina', 'print', 25, $print, 'dokumen.pdf', S::Completed],
            [2, 2, '11:00', 'u-rina', 'banner', 1, $banner(1), 'bazar.pdf', S::Cancelled, 'khusus' => 60000],
            [2, 5, '10:00', 'u-rina', 'stiker', 10, $stiker, $rina, S::ReadyForPickup, 'designer' => 'u-fajar', 'eta' => 3, 'versi' => ['setuju']],
            [3, 8, '08:00', 'u-sari', 'stiker', 5, $stiker, ['Logo toko bunga Wulan, garis tipis, merah muda.', 'Ø 4 cm', 'photo-f66521750-500.jpg'], S::Designing, 'designer' => 'u-fajar', 'eta' => 4, 'versi' => ['kembali:Tambah outline putih di logo.']],
            [3, 9, '13:00', 'u-budi', 'print', 40, ['Ukuran' => 'A3'] + $print, 'brosur.pdf', S::ReadyForProduction],
            [3, 11, '08:00', 'u-sari', 'banner', 1, $banner(3), 'promo-3x1.pdf', S::InProduction],
            [3, 12, '15:00', 'u-budi', 'print', 100, $print, 'formulir.pdf', S::WaitingPayment],
            [4, 1, '08:00', 'u-budi', 'banner', 1, $banner(3), $senja, S::AdminDesignReview, 'designer' => 'u-fajar', 'eta' => 7, 'versi' => ['']],
            [4, 3, '08:10', 'u-rina', 'stiker', 10, $stiker, $rina, S::WaitingCustomerReview, 'designer' => 'u-fajar', 'eta' => 7, 'versi' => ["revisi:$revisi", 'lolos']],
            [4, 4, '13:40', 'u-sari', 'print', 25, $print, 'modul.pdf', S::PaymentVerification],
            [4, 5, '14:05', 'u-budi', 'banner', 1, $banner(2), 'banner-promo-budi.pdf', S::New],
            [4, 6, '16:00', 'u-rina', 'print', 30, $print, 'undangan.pdf', S::PaymentRejected],
            [5, 1, '08:10', 'u-rina', 'stiker', 20, $stiker, $rina, S::WaitingCustomerReview, 'designer' => 'u-putri', 'eta' => 9, 'versi' => ["revisi:$revisi", 'revisi:Teks Halal dibuat lebih tebal.', 'revisi:Jarak tepi dirapikan.', 'lolos']],
            [5, 2, '22:00', 'u-rina', 'stiker', 10, $stiker, $rina, S::WaitingPayment],
            [5, 3, '09:30', 'u-rina', 'banner', 1, $banner(3), 'banner-lengkung.ai', S::WaitingPriceConfirmation, 'khusus' => 140000],
            [5, 4, '09:45', 'u-rina', 'print', 50, $print, 'daftar-menu.pdf', S::WaitingPriceConfirmation],
            [5, 5, '10:00', 'u-rina', 'banner', 1, $banner(2), 'promo.jpg', S::NeedsReupload],
            [5, 6, '10:30', 'u-budi', 'stiker', 5, $stiker, $senja, S::Designing, 'designer' => 'u-putri', 'eta' => 10],
            [5, 7, '12:00', 'u-sari', 'banner', 1, $banner(2), ['Teks “Diskon Akhir Tahun 30%”, merah dan putih.', null, null], S::Designing],
            [5, 8, '11:00', 'u-rina', 'banner', 1, $banner(3), $rina, S::Designing, 'designer' => 'u-fajar'],
        ] as $p) {
            $this->jalankan($p);
        }
    }

    private function jalankan(array $p): void
    {
        [$hari, $nomor, $jam, $customerId, $produk, $jumlah, $specs, $desain, $akhir] = $p;
        $this->jam = CarbonImmutable::parse(self::hari($hari)->toDateString()." $jam");
        $l = $this->layanan;
        $c = User::find($customerId);
        $dibantu = is_array($desain);
        $id = strtolower(self::kode($hari, $nomor));
        $sampai = fn (S $s) => Order::whereKey($id)->value('orderStatus') === $s;
        $a = fn (callable $kerja) => $this->langkah($kerja);

        $a(fn () => $l->buat($c, [
            'productId' => $produk, 'quantity' => $jumlah, 'specs' => $specs, 'designService' => $dibantu ? 'assisted' : 'self',
            'brief' => $dibantu ? ['description' => $desain[0], 'ukuran' => $produk === 'banner' ? null : $desain[1]] : null,
        ], $dibantu ? null : self::berkas($desain), $dibantu && $desain[2] ? self::berkas($desain[2]) : null, strtoupper($id)));
        if ($akhir === S::New) {
            return;
        }
        if ($akhir === S::NeedsReupload) {
            $a(fn () => $l->mintaUnggahUlang($id, $this->admin, 'Resolusi di bawah 150 dpi untuk ukuran 2×1 m.'));

            return;
        }
        $a(fn () => $l->loloskan($id, $this->admin, isset($p['khusus']) ? ['printCost' => $p['khusus'], 'designCost' => 0, 'notes' => 'Potongan melengkung mengikuti bentuk logo.'] : null));
        if ($akhir === S::WaitingPriceConfirmation) {
            return;
        }
        $a(fn () => $l->putuskanHarga($id, $c, $akhir !== S::Cancelled));
        if ($sampai($akhir)) {
            return;
        }
        $a(fn () => $l->unggahBukti($id, $c, self::berkas('bukti.png')));
        if ($sampai($akhir)) {
            return;
        }
        if ($akhir === S::PaymentRejected) {
            $a(fn () => $l->tolakBayar($id, $this->admin, 'Nominal di bukti tidak terbaca.'));

            return;
        }
        $a(fn () => $l->sahkanBayar($id, $this->admin, Order::find($id)->totalPrice));
        if (isset($p['designer'])) {
            $d = User::find($p['designer']);
            $a(fn () => $l->tugaskan($id, $this->admin, $d, 'Pakai font tebal, kontras tinggi untuk cetak kecil.'));
            isset($p['eta']) && $a(fn () => $l->isiEstimasi($id, $d, self::hari($p['eta'])));
            foreach ($p['versi'] ?? [] as $i => $hasil) {
                [$hasil, $alasan] = explode(':', $hasil) + [1 => null];
                $a(fn () => $l->unggahVersi($id, $d, self::berkas('card-stiker-a4.jpg'), self::berkas('desain-v'.($i + 1).'.pdf'), 'Warna dan ukuran logo disesuaikan.'));
                $hasil && $a(fn () => $l->periksaDesain($id, $this->admin, $i + 1, $hasil === 'kembali' ? $alasan : null));
                in_array($hasil, ['revisi', 'setuju']) && $a(fn () => $l->tinjauDesain($id, $c, $i + 1, $alasan));
            }
        }
        foreach ([S::InProduction, S::ReadyForPickup, S::Completed] as $tahap) {
            if (! $sampai($akhir)) {
                $a(fn () => $l->majukanProduksi($id, $this->admin, $tahap));
            }
        }
    }

    private function chat(): void
    {
        foreach ([
            ['u-rina', 'u-rina', null, 'Halo Kak, mau tanya. Stiker label 5 × 5 cm bisa selesai Sabtu?', 4, '07:40'],
            ['u-rina', 'u-dimas', null, 'Halo Kak Rina! Bisa. Setelah desain disetujui, cetak 1 hari.', 4, '07:42'],
            ['u-rina', 'u-rina', 3, 'Ini pesanannya ya Kak. Hijaunya tolong yang terang.', 4, '13:45'],
            ['u-rina', 'u-dimas', 3, 'Siap, Kak. Setelah pembayaran terverifikasi desainer langsung mulai.', 4, '13:50'],
            ['u-budi', 'u-budi', 5, 'Tolong pakai logo versi terbaru ya, sudah ada di file.', 4, '14:06'],
            ['u-budi', 'u-dimas', 5, 'Baik, file sedang kami cek. Kami kabari kalau perlu diunggah ulang.', 4, '14:10'],
            ['u-sari', 'u-sari', 4, 'Kak, bukti transfer sudah saya unggah ya.', 4, '16:03'],
            ['u-rina', 'u-dimas', 3, 'Kalau masih ada yang perlu diubah, ajukan revisi di halaman pesanan ya, Kak.', 5, '10:30'],
        ] as [$customer, $pengirim, $nomor, $pesan, $hari, $jam]) {
            $t = ChatThread::firstOrCreate(['customerId' => $customer], ['createdAt' => self::hari($hari)]);
            $m = ChatMessage::create(['messageId' => (string) Str::uuid(), 'threadId' => $t->threadId, 'senderId' => $pengirim, 'orderId' => $nomor ? strtolower(self::kode($hari === 5 ? 4 : $hari, $nomor)) : null, 'orderOwnerId' => $nomor ? $customer : null, 'message' => $pesan, 'sentAt' => self::hari($hari)->setTimeFromTimeString($jam)]);
            // Hanya dua pesan terakhir yang belum dibaca.
            $m->sentAt->lt(self::hari(4)->setTime(15, 0)) && DB::table('chat_reads')->insert(['messageId' => $m->messageId, 'userId' => $pengirim === $customer ? 'u-dimas' : $customer, 'readAt' => $m->sentAt]);
        }
    }

    /** Kode pesanan contoh ke-$nomor pada hari contoh $hari. */
    public static function kode(int $hari, int $nomor): string
    {
        return 'PS-'.self::hari($hari)->format('ymd').sprintf('-%03d', $nomor);
    }

    private static function hari(int $n): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp($_SERVER['REQUEST_TIME'], config('app.timezone'))->startOfDay()->addDays($n - 6);
    }

    private function langkah(callable $kerja): void
    {
        Carbon::setTestNow($this->jam);
        $kerja();
        $this->jam = $this->jam->addMinutes(40);
    }

    /** Berkas asli kecil dengan isi yang sesuai ekstensinya. */
    public static function berkas(string $nama): UploadedFile
    {
        if (is_file(public_path("img/$nama"))) {
            return new UploadedFile(public_path("img/$nama"), $nama, null, null, true);
        }
        $isi = match (pathinfo($nama, PATHINFO_EXTENSION)) {
            'jpg' => file_get_contents(public_path('img/card-banner-2x1.jpg')),
            'png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='),
            'psd' => '8BPS contoh', 'cdr' => 'RIFF contoh',
            default => "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF",
        };

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }
}
