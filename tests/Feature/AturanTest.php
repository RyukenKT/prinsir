<?php

namespace Tests\Feature;

use App\Enums\OrderStatus as S;
use App\Models\ChatThread;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\Pesanan;
use App\Support\Bacaan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Aturan bisnis lewat HTTP, dinamai menurut U01–U21 di dokumen uji. */
class AturanTest extends TestCase
{
    private function aksi(string $peran, string $url, array $data = [])
    {
        return $this->masuk($peran)->postJson($url, $data);
    }

    private function statusPesanan(string $id): S
    {
        return Order::find($id)->orderStatus;
    }

    private function pesan(array $ubah = [], string $oleh = 'dewi'): string
    {
        return basename($this->aksi($oleh, '/pesanan', $this->masukan($ubah))->assertOk()->json('redirect'));
    }

    private function unggahVersi(string $id, string $oleh = 'fajar')
    {
        return $this->aksi($oleh, "/designer/aksi/tugas/$id/versi", ['preview' => DatabaseSeeder::berkas('card-stiker-a4.jpg'), 'master' => DatabaseSeeder::berkas('master.pdf'), 'notes' => 'ok']);
    }

    public function test_u01_u02_daftar_selalu_customer(): void
    {
        $d = ['name' => 'Tono', 'email' => 'Tono@Contoh.test', 'phone' => '812 3456 7890', 'password' => 'rahasia-uji', 'role' => 'admin', 'isActive' => 0];
        $this->postJson('/daftar', ['password' => 'tujuh77'] + $d)->assertJsonValidationErrors('password');
        $this->postJson('/daftar', $d)->assertOk()->assertJsonPath('redirect', route('katalog'));
        $u = User::firstWhere('email', 'tono@contoh.test');
        $this->assertSame(['customer', true, '+6281234567890'], [$u->role, $u->isActive, $u->phone]);
        $this->assertNotSame('rahasia-uji', $u->password);
        $this->assertAuthenticatedAs($u);
        $this->get('/admin')->assertForbidden();
        $this->app['auth']->logout();
        $this->postJson('/daftar', $d)->assertJsonPath('message', 'Akun sudah tersedia')->assertJsonPath('errors.email.0', 'Akun sudah tersedia');
    }

    public function test_pesan_galat_berbahasa_indonesia(): void
    {
        $this->postJson('/daftar', ['email' => 'x', 'phone' => '0812', 'password' => 'pendek'])
            ->assertJsonPath('errors.name.0', 'Nama wajib diisi.')->assertJsonPath('errors.password.0', 'Password minimal 8 karakter.')
            ->assertJsonPath('message', 'Nama wajib diisi. (dan 3 kesalahan lain)')->assertDontSee('validation.');
        foreach (['accepted', 'after_or_equal', 'between.numeric', 'date_format', 'dimensions', 'exists', 'in', 'integer', 'max.file', 'max.string', 'min.numeric', 'numeric', 'required_if', 'unique', 'uploaded', 'uuid'] as $aturan) {
            $this->assertTrue(trans()->has("validation.$aturan"), $aturan);
        }
    }

    public function test_u14_percobaan_dibatasi_dan_akun_nonaktif_ditolak(): void
    {
        foreach (range(1, 5) as $i) {
            $this->post('/masuk', ['email' => 'budi@contoh.test', 'password' => 'salah']);
        }
        $this->post('/masuk', ['email' => 'budi@contoh.test', 'password' => DatabaseSeeder::PASSWORD]);
        $this->assertGuest();
        $this->akun('sari')->update(['isActive' => false]);
        $this->post('/masuk', ['email' => 'sari@contoh.test', 'password' => DatabaseSeeder::PASSWORD]);
        $this->assertGuest();
        $this->masuk('sari')->get('/katalog')->assertForbidden();
    }

    public function test_harga_dihitung_server(): void
    {
        $id = $this->pesan(['totalPrice' => 1, 'orderStatus' => 'completed', 'customerId' => 'u-rina', 'specs' => ['panjang' => 2, 'lebar' => 1.5, 'Bahan' => 'Flexi 340 gsm', 'Finishing' => 'Tanpa'], 'quantity' => 2]);
        $o = Order::find($id);
        $this->assertSame([180000, S::New, 'u-dewi'], [$o->totalPrice, $o->orderStatus, $o->customerId]);
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/review", ['decision' => 'passed'])->assertOk();
        $q = Order::find($id)->quotes->last();
        $this->assertSame([150000, 30000, 0, 180000], [$q->printCost, $q->optionCost, $q->designCost, $q->total]);
    }

    public function test_masukan_pesanan_divalidasi(): void
    {
        $specs = $this->masukan()['specs'];
        foreach ([
            ['specs' => ['Bahan' => 'Emas'] + $specs], ['specs' => ['panjang' => 0.4] + $specs], ['specs' => ['lebar' => 51] + $specs], ['specs' => ['panjang' => 1.25] + $specs],
            ['quantity' => 0], ['quantity' => 10001], ['designService' => 'assisted', 'brief' => ['description' => '']], ['file' => null], ['notes' => str_repeat('a', 501)],
        ] as $ubah) {
            $this->aksi('dewi', '/pesanan', $this->masukan($ubah))->assertStatus(422);
        }
        // Print tidak punya jasa desain (U01 varian layanan).
        $print = ['productId' => 'print', 'specs' => ['Ukuran' => 'A4', 'Kertas' => 'HVS 70 gsm', 'Warna' => 'Berwarna', 'Sisi cetak' => '1 sisi']];
        $this->aksi('dewi', '/pesanan', $this->masukan($print + ['designService' => 'assisted', 'brief' => ['description' => 'a', 'ukuran' => 'A4']]))->assertJsonValidationErrors('designService');
        Product::find('banner')->update(['isAvailable' => false]);
        $this->aksi('dewi', '/pesanan', $this->masukan())->assertNotFound();
        $this->assertSame(0, Order::where('customerId', 'u-dewi')->count());
    }

    public function test_u07_u17_file_diperiksa_isinya(): void
    {
        $palsu = UploadedFile::fake()->createWithContent('desain.pdf', '<?php echo 1;');
        $this->aksi('dewi', '/pesanan', $this->masukan(['file' => $palsu]))->assertJsonValidationErrors('file');
        $this->aksi('dewi', '/pesanan', $this->masukan(['file' => UploadedFile::fake()->create('desain.pdf', 50 * 1024 + 1)]))->assertJsonValidationErrors('file');
        foreach (['a.ai', 'a.psd', 'a.cdr', 'a.jpg', 'a.png'] as $nama) {
            $this->pesan(['file' => DatabaseSeeder::berkas($nama)]);
        }
        $id = $this->lunas(true)->orderId;
        $this->aksi('fajar', "/designer/aksi/tugas/$id/versi", ['preview' => DatabaseSeeder::berkas('p.png'), 'master' => DatabaseSeeder::berkas('m.psd')])->assertJsonValidationErrors('master');
        $this->aksi('fajar', "/designer/aksi/tugas/$id/versi", ['preview' => DatabaseSeeder::berkas('p.png')])->assertJsonValidationErrors('master');
    }

    public function test_batas_500_mb_per_pesanan(): void
    {
        $id = self::contoh(5, 5);
        $jalan = Storage::disk('local')->path("pesanan/$id/besar.bin");
        $f = fopen($jalan, 'w');
        ftruncate($f, Pesanan::BATAS_PESANAN);
        fclose($f);
        $this->aksi('rina', "/pesanan/$id/file", ['file' => DatabaseSeeder::berkas('baru.pdf')])->assertJsonValidationErrors('file');
        unlink($jalan);
        $this->assertSame(S::NeedsReupload, $this->statusPesanan($id));
    }

    public function test_alur_mandiri_unggah_ulang_sampai_selesai(): void
    {
        $id = $this->pesan();
        $lama = Order::find($id)->files->first()->fileURL;
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/review", ['decision' => 'needs_reupload'])->assertJsonValidationErrors('notes');
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/review", ['decision' => 'needs_reupload', 'notes' => 'Buram'])->assertOk();
        $this->aksi('dewi', "/pesanan/$id/file", ['file' => DatabaseSeeder::berkas('baru.pdf')])->assertOk();
        $this->assertCount(2, Order::find($id)->files);
        Storage::disk('local')->assertExists($lama);
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/review", ['decision' => 'passed'])->assertOk();

        // U20: harga standar tidak bisa ditolak, juga lewat permintaan langsung.
        $this->aksi('dewi', "/pesanan/$id/harga", ['decision' => 'rejected'])->assertForbidden();
        $this->aksi('dewi', "/pesanan/$id/harga", ['decision' => 'accepted'])->assertOk();
        // U08: tanpa persetujuan kebijakan tidak ada bukti.
        $this->aksi('dewi', "/pesanan/$id/pembayaran", ['proof' => DatabaseSeeder::berkas('b.png')])->assertJsonValidationErrors('policyAccepted');
        $bayar = fn () => $this->aksi('dewi', "/pesanan/$id/pembayaran", ['policyAccepted' => 1, 'proof' => DatabaseSeeder::berkas('b.png')]);
        $bayar()->assertOk();
        $bayar()->assertStatus(409);
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/pembayaran", ['decision' => 'rejected', 'notes' => 'Buram'])->assertOk();
        $bayar()->assertOk();
        $this->assertSame(['rejected', 'pending'], Payment::where('orderId', $id)->orderBy('paymentId')->pluck('paymentStatus')->all());
        $this->assertSame(1, DB::table('policy_acceptances')->where('orderId', $id)->count());

        // U09: nominal harus sama.
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/pembayaran", ['decision' => 'verified', 'amount' => 49999])->assertJsonValidationErrors('amount');
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/pembayaran", ['decision' => 'verified', 'amount' => 50000])->assertOk();
        $this->assertSame(S::ReadyForProduction, $this->statusPesanan($id));

        // Urutan produksi tidak bisa dilompati atau diulang.
        $maju = fn ($s) => $this->aksi('dimas', "/admin/aksi/pesanan/$id/produksi", ['orderStatus' => $s]);
        $maju('completed')->assertStatus(409);
        foreach (['in_production', 'ready_for_pickup', 'completed'] as $s) {
            $maju($s)->assertOk();
            $maju($s)->assertStatus(409);
        }
        $this->assertSame(['new', 'needs_reupload', 'new', 'waiting_price_confirmation', 'waiting_payment', 'payment_verification', 'payment_rejected', 'payment_verification', 'ready_for_production', 'in_production', 'ready_for_pickup', 'completed'], Order::find($id)->history->pluck('newStatus')->all());
        $this->assertSame(1, Notification::where(['orderId' => $id, 'userId' => 'u-dewi', 'eventType' => 'Pesanan siap diambil'])->count());
    }

    public function test_alur_dibantu_satu_revisi_sampai_selesai(): void
    {
        $id = $this->lunas(true)->orderId;
        $this->unggahVersi($id)->assertOk();
        // U10: versi yang belum diperiksa tidak terlihat dan tidak bisa disetujui Customer.
        $this->masuk('dewi')->get("/pesanan/$id")->assertDontSee('Setujui Desain');
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'approved', 'versionNumber' => 1])->assertStatus(409);
        $periksa = fn ($v) => $this->aksi('dimas', "/admin/aksi/pesanan/$id/desain", ['decision' => 'passed', 'versionNumber' => $v]);
        $periksa(1)->assertOk();
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'revision', 'versionNumber' => 1])->assertJsonValidationErrors('comments');
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'revision', 'versionNumber' => 1, 'comments' => 'Lebih besar'])->assertOk();

        // DSN-05: dikembalikan Admin tidak mengurangi kuota.
        $this->unggahVersi($id)->assertOk();
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/desain", ['decision' => 'returned', 'versionNumber' => 2, 'notes' => 'Rapikan'])->assertOk();
        $this->assertSame(2, Order::find($id)->sisaRevisi());
        $this->unggahVersi($id)->assertOk();
        $periksa(2)->assertStatus(409);
        $periksa(3)->assertOk();
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'approved', 'versionNumber' => 1])->assertStatus(409);
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'approved', 'versionNumber' => 3])->assertOk();

        // Terkunci setelah disetujui, dan semua versi tetap ada.
        $this->unggahVersi($id)->assertStatus(409);
        $this->aksi('dewi', "/pesanan/$id/desain", ['reviewAction' => 'revision', 'versionNumber' => 3, 'comments' => 'x'])->assertStatus(409);
        $this->assertCount(3, Order::find($id)->deliverables);
        foreach (['in_production', 'ready_for_pickup', 'completed'] as $s) {
            $this->aksi('dimas', "/admin/aksi/pesanan/$id/produksi", ['orderStatus' => $s])->assertOk();
        }
        $this->assertSame(S::Completed, $this->statusPesanan($id));
        $this->masuk('fajar')->get('/designer/riwayat')->assertSee(strtoupper($id));
    }

    public function test_u10_estimasi_wajib_dan_tersimpan_riwayatnya(): void
    {
        $id = self::contoh(5, 8);
        $this->unggahVersi($id)->assertStatus(409);
        $this->aksi('fajar', "/designer/aksi/tugas/$id/estimasi", ['designEta' => ''])->assertJsonValidationErrors('designEta');
        $this->aksi('fajar', "/designer/aksi/tugas/$id/estimasi", ['designEta' => today()->subDay()->toDateString()])->assertJsonValidationErrors('designEta');
        foreach ([1, 2] as $n) {
            $this->aksi('fajar', "/designer/aksi/tugas/$id/estimasi", ['designEta' => today()->addDays($n)->toDateString()])->assertOk();
        }
        $this->assertSame(2, DB::table('design_eta_history')->where('assignmentId', Order::find($id)->assignment->assignmentId)->count());
        $this->unggahVersi($id)->assertOk();
    }

    public function test_estimasi_jadi_untuk_kedua_layanan(): void
    {
        $lusa = today()->addDays(2);
        foreach ([false, true] as $dibantu) {
            $id = $this->lunas($dibantu)->orderId;
            $simpan = fn ($tanggal, $oleh = 'dimas') => $this->aksi($oleh, "/admin/aksi/pesanan/$id/estimasi-jadi", ['estimatedCompletion' => $tanggal]);
            $this->masuk('dewi')->get("/pesanan/$id")->assertSee('menunggu diisi Admin');
            $this->masuk('dimas')->get("/admin/pesanan/$id")->assertSee('Tanggal jadi');
            $simpan(today()->subDay()->toDateString())->assertJsonPath('message', 'Estimasi jadi tidak boleh sebelum hari ini.');
            $simpan($lusa->toDateString(), 'dewi')->assertForbidden();
            $simpan($lusa->toDateString(), 'fajar')->assertForbidden();
            $simpan($lusa->toDateString())->assertOk();
            $simpan($lusa->toDateString())->assertOk();
            $this->assertSame(1, Notification::where(['orderId' => $id, 'userId' => 'u-dewi', 'eventType' => 'Estimasi jadi'])->count());
            $this->masuk('dewi')->get("/pesanan/$id")->assertSee($lusa->translatedFormat('l, j F Y'));
            $this->masuk('dimas')->get("/admin/pesanan/$id")->assertSee('value="'.$lusa->toDateString().'"', false);
        }
        foreach (Order::whereNotIn('orderStatus', Order::DIKERJAKAN)->get() as $o) {
            $this->masuk('dimas')->get("/admin/pesanan/$o->orderId")->assertDontSee('Tanggal jadi');
            $this->aksi('dimas', "/admin/aksi/pesanan/$o->orderId/estimasi-jadi", ['estimatedCompletion' => $lusa->toDateString()])->assertStatus(409);
        }
    }

    public function test_u11_u21_kuota_habis_ditolak_server(): void
    {
        $id = self::contoh(5, 1);
        $this->aksi('rina', "/pesanan/$id/desain", ['reviewAction' => 'revision', 'versionNumber' => 4, 'comments' => 'Sekali lagi'])->assertStatus(409);
        $this->assertSame(S::WaitingCustomerReview, $this->statusPesanan($id));
        $this->aksi('rina', "/pesanan/$id/desain", ['reviewAction' => 'approved', 'versionNumber' => 4])->assertOk();
    }

    public function test_u20_penawaran_khusus_ditolak_membatalkan(): void
    {
        $id = self::contoh(5, 3);
        $this->aksi('rina', "/pesanan/$id/harga", ['decision' => 'rejected', 'decisionNote' => 'Terlalu mahal'])->assertOk();
        $this->assertSame(S::Cancelled, $this->statusPesanan($id));
        $this->assertSame(1, DB::table('cancellations')->where('orderId', $id)->count());
        Product::find('banner')->update(['needsCustomQuote' => true]);
        $this->aksi('dimas', '/admin/aksi/pesanan/'.self::contoh(4, 5).'/review', ['decision' => 'passed'])->assertStatus(422);
    }

    public function test_d9_batal_hanya_sebelum_bayar(): void
    {
        $batal = fn ($id, $alasan = 'Diminta customer') => $this->aksi('dimas', "/admin/aksi/pesanan/$id/batal", ['reason' => $alasan]);
        $this->assertEqualsCanonicalizing(['new', 'needs_reupload', 'waiting_price_confirmation', 'waiting_payment', 'payment_rejected'], array_column(Order::BISA_BATAL, 'value'));

        // Batas bayar sudah lewat: alasan boleh kosong.
        $lewat = self::contoh(3, 12);
        $batal($lewat, '')->assertOk();
        $this->assertSame('Pembayaran tidak masuk dalam 24 jam.', Order::find($lewat)->cancellation->reason);

        foreach (Order::all() as $o) {
            $bisa = in_array($o->orderStatus, Order::BISA_BATAL, true);
            $halaman = $this->masuk('dimas')->get("/admin/pesanan/$o->orderId")->assertOk();
            $bisa ? $halaman->assertSee('Batalkan Pesanan') : $halaman->assertDontSee('Batalkan Pesanan');
            if (! $bisa) {
                $batal($o->orderId)->assertStatus(409);
                $this->assertSame($o->orderStatus, $this->statusPesanan($o->orderId));

                continue;
            }
            $this->aksi('dewi', "/admin/aksi/pesanan/$o->orderId/batal", ['reason' => 'x'])->assertForbidden();
            if (! (in_array($o->orderStatus, Order::BELUM_BAYAR, true) && $o->quotes->last()->paymentDueAt->isPast())) {
                $batal($o->orderId, '')->assertJsonValidationErrors('reason');
            }
            $batal($o->orderId)->assertOk();
            $this->assertSame(S::Cancelled, $this->statusPesanan($o->orderId));
            $this->get("/admin/pesanan/$o->orderId")->assertOk()->assertSee('Diminta customer');
            $this->app['auth']->forgetGuards();
            $this->actingAs($o->customer)->get("/pesanan/$o->orderId")->assertOk()->assertSee('Diminta customer');
        }
    }

    public function test_d9_customer_membatalkan_sebelum_bayar(): void
    {
        foreach (Order::with('customer', 'quotes')->get() as $o) {
            $pemilik = substr($o->customerId, 2);
            $bisa = in_array($o->orderStatus, Order::BISA_BATAL, true);
            $khusus = $o->orderStatus === S::WaitingPriceConfirmation && $o->quotes->last()->kind === 'custom';
            $halaman = $this->masuk($pemilik)->get("/pesanan/$o->orderId")->assertOk();
            $bisa && ! $khusus ? $halaman->assertSee('Batalkan Pesanan') : $halaman->assertDontSee('Batalkan Pesanan');
            $this->aksi($pemilik === 'dewi' ? 'budi' : 'dewi', "/pesanan/$o->orderId/batal")->assertNotFound();
            $this->aksi($pemilik, "/pesanan/$o->orderId/batal")->assertStatus($bisa ? 200 : 409);
            $this->assertSame($bisa ? S::Cancelled : $o->orderStatus, $this->statusPesanan($o->orderId));
            $this->assertSame((int) $bisa, Notification::where(['userId' => 'u-dimas', 'orderId' => $o->orderId, 'message' => 'Dibatalkan oleh customer.'])->count());
            $this->get("/pesanan/$o->orderId")->assertOk();
        }
    }

    public function test_admin_hanya_dibuat_lewat_perintah(): void
    {
        $tanya = fn ($email, $ulang) => $this->artisan('printsir:admin')->expectsQuestion('Nama lengkap', 'Pemilik')->expectsQuestion('Email', $email)
            ->expectsQuestion('Password (minimal 8 karakter, tidak tampil saat diketik)', 'rahasia-uji')->expectsQuestion('Ulangi password', $ulang);
        $tanya('Pemilik@contoh.test', 'beda')->assertFailed()->run();
        $tanya('rina@contoh.test', 'rahasia-uji')->assertFailed()->run();
        $tanya('Pemilik@contoh.test', 'rahasia-uji')->assertSuccessful()->run();
        $this->post('/masuk', ['email' => 'pemilik@contoh.test', 'password' => 'rahasia-uji'])->assertRedirect('/admin');
    }

    public function test_preview_rusak_ditolak(): void
    {
        $id = $this->lunas(true)->orderId;
        $rusak = UploadedFile::fake()->createWithContent('p.jpg', "\xFF\xD8\xFF rusak");
        $this->aksi('fajar', "/designer/aksi/tugas/$id/versi", ['preview' => $rusak, 'master' => DatabaseSeeder::berkas('m.pdf')])->assertJsonValidationErrors('preview');
    }

    public function test_u04_u05_aksi_orang_lain_ditolak(): void
    {
        $id = self::contoh(5, 4);
        $this->aksi('budi', "/pesanan/$id/harga", ['decision' => 'accepted'])->assertNotFound();
        $this->aksi('fajar', "/admin/aksi/pesanan/$id/review", ['decision' => 'passed'])->assertForbidden();
        $this->aksi('putri', '/designer/aksi/tugas/'.self::contoh(5, 8).'/estimasi', ['designEta' => today()->toDateString()])->assertNotFound();
        $this->assertSame(S::WaitingPriceConfirmation, $this->statusPesanan($id));
    }

    public function test_file_privat_perlu_tanda_tangan_dan_hak(): void
    {
        $id = $this->lunas(true)->orderId;
        $this->unggahVersi($id)->assertOk();
        $v = Order::find($id)->deliverables->last()->deliverableId;
        $buka = fn ($siapa, $jenis, $kunci) => $this->masuk($siapa)->get(Bacaan::tautan($jenis, $kunci));

        $this->masuk('dewi')->get("/berkas/preview/$v")->assertForbidden();
        $buka('dewi', 'preview', $v)->assertNotFound();
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/desain", ['decision' => 'passed', 'versionNumber' => 1])->assertOk();
        $buka('dewi', 'preview', $v)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $buka('dewi', 'master', $v)->assertNotFound();
        $asli = $buka('fajar', 'preview', $v)->streamedContent();
        $cap = $buka('dewi', 'preview', $v)->streamedContent();
        $this->assertNotSame($asli, $cap);
        $this->assertSame(IMAGETYPE_JPEG, getimagesizefromstring($cap)[2]);
        $buka('rina', 'preview', $v)->assertNotFound();
        $buka('fajar', 'master', $v)->assertOk()->assertDownload('master.pdf');
        $buka('putri', 'preview', $v)->assertNotFound();

        $bukti = Order::find($id)->payments->last()->paymentId;
        $buka('dimas', 'bukti', $bukti)->assertOk();
        $buka('fajar', 'bukti', $bukti)->assertNotFound();
        $url = Bacaan::tautan('bukti', $bukti);
        $this->travel(2)->hours();
        $this->masuk('dimas')->get($url)->assertForbidden();
    }

    public function test_pengalihan_mencabut_akses_designer_lama(): void
    {
        $id = self::contoh(4, 3);
        DB::table('orders')->where('orderId', $id)->update(['orderStatus' => 'designing']);
        $v = Order::find($id)->deliverables->last()->deliverableId;
        $this->masuk('fajar')->get("/designer/tugas/$id")->assertOk();
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/penugasan", ['designerId' => 'u-rina'])->assertJsonValidationErrors('designerId');
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/penugasan", ['designerId' => 'u-fajar'])->assertStatus(409);
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/penugasan", ['designerId' => 'u-putri'])->assertOk();
        $this->masuk('fajar')->get("/designer/tugas/$id")->assertNotFound();
        $this->get(Bacaan::tautan('preview', $v))->assertNotFound();
        $this->assertCount(0, Bacaan::chatTugas($id, $this->akun('fajar')));
        $this->unggahVersi($id)->assertNotFound();
        $this->masuk('putri')->get("/designer/tugas/$id")->assertOk()->assertSee('Hijaunya tolong yang terang');
        $this->unggahVersi($id, 'putri')->assertStatus(409);
    }

    public function test_chat_sebelum_pesanan_dan_kirim_ulang(): void
    {
        $m = ['messageId' => (string) Str::uuid(), 'message' => 'Halo, <b>buka</b> jam berapa?'];
        $this->aksi('dewi', '/chat/pesan', $m)->assertOk()->assertJsonPath('data.dariSaya', true);
        $this->aksi('dewi', '/chat/pesan', $m)->assertOk();
        $this->masuk('dewi')->getJson('/chat/pesan')->assertJsonCount(1, 'data');
        $this->aksi('dewi', '/chat/pesan', ['message' => 'Beda'] + $m)->assertStatus(409);
        $this->aksi('budi', '/chat/pesan', $m)->assertStatus(409);
        $this->assertSame(1, ChatThread::where('customerId', 'u-dewi')->count());

        // U16: terbaca hanya untuk pesan yang ditandai, per akun.
        $admin = $this->akun('dimas');
        $awal = Bacaan::chatBelumDibaca($admin);
        $this->aksi('dewi', '/chat/baca', ['messageId' => $m['messageId']])->assertNotFound();
        $this->aksi('dimas', '/admin/aksi/chat/u-dewi/baca', ['messageId' => $m['messageId']])->assertOk();
        $this->aksi('dimas', '/admin/aksi/chat/u-dewi/baca', ['messageId' => $m['messageId']])->assertOk();
        $this->assertSame($awal - 1, Bacaan::chatBelumDibaca($admin));
        $this->aksi('dimas', '/admin/aksi/chat/u-dewi', ['messageId' => (string) Str::uuid(), 'message' => 'Jam 8'])->assertOk();
        $this->masuk('dewi')->getJson('/chat/pesan')->assertJsonPath('data.1.pengirim', 'Admin')->assertJsonPath('data.1.dibaca', false);

        // Pesanan pertama tetap memakai percakapan yang sama.
        $id = $this->pesan();
        $this->aksi('dewi', '/chat/pesan', ['messageId' => (string) Str::uuid(), 'message' => 'Ini pesanannya', 'orderId' => $id])->assertOk();
        $this->assertSame(1, ChatThread::where('customerId', 'u-dewi')->count());
    }

    public function test_u15_u19_batas_kirim_chat(): void
    {
        $isi = fn ($tambah = []) => ['messageId' => (string) Str::uuid(), 'message' => 'x'] + $tambah;
        $this->aksi('dewi', '/chat/pesan', $isi(['orderId' => self::contoh(4, 3)]))->assertNotFound();
        $this->aksi('dimas', '/admin/aksi/chat/u-dewi', $isi(['orderId' => self::contoh(4, 3)]))->assertNotFound();
        $this->aksi('dimas', '/admin/aksi/chat/u-fajar', $isi())->assertNotFound();
        $this->aksi('fajar', '/chat/pesan', $isi())->assertForbidden();
        $this->aksi('fajar', '/admin/aksi/chat/u-rina', $isi())->assertForbidden();
        $this->aksi('dewi', '/chat/pesan', ['message' => str_repeat('a', 2001)] + $isi())->assertJsonValidationErrors('message');
        $internal = new ChatThread(['assignmentId' => 'x']);
        $this->assertFalse($this->akun('dimas')->can('kirim', $internal));
        $this->assertFalse($this->akun('fajar')->can('kirim', new ChatThread(['customerId' => 'u-rina'])));
    }

    public function test_d11_chat_admin_designer_per_tugas(): void
    {
        Storage::fake('local');
        $id = $this->lunas(true)->orderId;
        $isi = fn ($tambah = []) => $tambah + ['messageId' => (string) Str::uuid(), 'message' => 'Logo pakai versi putih'];
        [$admin, $designer] = ["/admin/aksi/chat-tugas/$id", "/designer/aksi/chat-tugas/$id"];
        $awal = Bacaan::chatBelumDibaca($this->akun('dimas'));

        $m = $isi(['attachment' => DatabaseSeeder::berkas('bukti.png')]);
        $this->aksi('dimas', $admin, $m)->assertOk()->assertJsonPath('data.dariSaya', true);
        $this->masuk('fajar')->getJson($designer)->assertJsonCount(1, 'data')->assertJsonPath('data.0.pengirim', 'Admin')->assertJsonPath('data.0.dibaca', false);
        $this->get(Bacaan::tautan('lampiran', $m['messageId']))->assertOk();
        $this->get('/designer/live-chat')->assertOk()->assertSee('Logo pakai versi putih')->assertSee('placeholder="Tulis pesan…"', false);
        $this->assertSame(1, Bacaan::chatTugasBelumDibaca($this->akun('fajar')));
        $this->aksi('fajar', "$designer/baca", ['messageId' => $m['messageId']])->assertOk();
        $this->assertSame(0, Bacaan::chatTugasBelumDibaca($this->akun('fajar')));

        $this->aksi('fajar', $designer, $isi(['message' => 'Siap, dikerjakan']))->assertOk();
        $this->masuk('dimas')->getJson($admin)->assertJsonCount(2, 'data')->assertJsonPath('data.1.pengirim', $this->akun('fajar')->name);
        $this->assertSame($awal + 1, Bacaan::chatBelumDibaca($this->akun('dimas')));
        $this->get("/admin/live-chat?tugas=$id")->assertOk()->assertSee('Siap, dikerjakan');

        // Customer dan Designer lain tidak melihat, membalas, atau membuka lampirannya.
        $this->masuk('dewi')->getJson('/chat/pesan')->assertJsonCount(0, 'data');
        $this->get(Bacaan::tautan('lampiran', $m['messageId']))->assertNotFound();
        $this->aksi('dewi', $designer, $isi())->assertForbidden();
        $this->masuk('putri')->getJson($designer)->assertNotFound();
        $this->get(Bacaan::tautan('lampiran', $m['messageId']))->assertNotFound();
        $this->aksi('putri', $designer, $isi())->assertNotFound();
        $this->aksi('fajar', $admin, $isi())->assertForbidden();
        $this->aksi('dimas', $admin, $isi(['orderId' => $id]))->assertNotFound();

        // Pengalihan membuka percakapan baru. Isi lama tidak ikut ke Designer pengganti.
        $this->aksi('dimas', "/admin/aksi/pesanan/$id/penugasan", ['designerId' => 'u-putri'])->assertOk();
        $this->masuk('fajar')->getJson($designer)->assertNotFound();
        $this->masuk('putri')->getJson($designer)->assertJsonCount(0, 'data');
        $this->assertSame($awal, Bacaan::chatBelumDibaca($this->akun('dimas')));
    }

    public function test_d11_chat_tugas_tertutup_setelah_selesai_atau_batal(): void
    {
        $isi = fn () => ['messageId' => (string) Str::uuid(), 'message' => 'x'];
        foreach ([['designer_assignments', ['assignmentStatus' => 'completed']], ['orders', ['orderStatus' => 'cancelled']]] as [$tabel, $ubah]) {
            $id = $this->lunas(true)->orderId;
            $this->aksi('dimas', "/admin/aksi/chat-tugas/$id", $isi())->assertOk();
            DB::table($tabel)->where('orderId', $id)->update($ubah);
            $this->aksi('fajar', "/designer/aksi/chat-tugas/$id", $isi())->assertForbidden();
            $this->aksi('dimas', "/admin/aksi/chat-tugas/$id", $isi())->assertForbidden();
            $this->masuk('fajar')->getJson("/designer/aksi/chat-tugas/$id")->assertOk()->assertJsonCount(1, 'data');
            $this->get("/designer/live-chat?tugas=$id")->assertOk()->assertSee('Tugas ini sudah ditutup')->assertDontSee('placeholder="Tulis pesan…"', false);
        }
    }

    public function test_chat_berhalaman(): void
    {
        foreach (range(1, 55) as $i) {
            $this->aksi('dewi', '/chat/pesan', ['messageId' => (string) Str::uuid(), 'message' => "Pesan $i"])->assertOk();
        }
        $r = $this->masuk('dewi')->getJson('/chat/pesan')->assertJsonCount(50, 'data')->assertJsonPath('adaSebelumnya', true)->assertJsonPath('data.49.message', 'Pesan 55');
        $this->getJson('/chat/pesan?sebelum='.$r->json('data.0.messageId'))->assertJsonCount(5, 'data')->assertJsonPath('data.0.message', 'Pesan 1')->assertJsonPath('adaSebelumnya', false);
    }

    public function test_notifikasi_terbaca_saat_dibuka(): void
    {
        $n = Notification::where('userId', 'u-rina')->whereNull('readAt')->firstOrFail();
        $this->masuk('budi')->get("/notifikasi/$n->notificationId")->assertNotFound();
        $this->masuk('rina')->get("/notifikasi/$n->notificationId")->assertRedirect("/pesanan/$n->orderId");
        $this->assertNotNull($n->fresh()->readAt);
    }

    public function test_admin_mengelola_toko(): void
    {
        $this->aksi('dimas', '/admin/aksi/produk', ['name' => 'Kartu Nama', 'satuan' => 'per lembar', 'basePrice' => 500, 'isAvailable' => 1, 'options' => ['Bahan' => [['label' => 'Art 260', 'extraPrice' => 0], ['label' => 'Art 310', 'extraPrice' => 100]]]])->assertOk();
        $p = Product::firstWhere('name', 'Kartu Nama');
        $this->masuk('dewi')->get('/katalog')->assertSee('Kartu Nama');
        $this->aksi('dimas', '/admin/aksi/produk', ['productId' => $p->productId, 'name' => 'Kartu Nama', 'basePrice' => 600, 'isAvailable' => 1, 'options' => ['Bahan' => [['label' => 'Art 310', 'extraPrice' => 150]]]])->assertOk();
        $this->assertSame([['Art 310', 150]], $p->fresh()->options->map(fn ($o) => [$o->label, $o->extraPrice])->all());
        $this->aksi('dimas', '/admin/aksi/produk', ['name' => 'kartu nama', 'satuan' => 'per lembar', 'basePrice' => -1])->assertJsonValidationErrors(['name', 'basePrice']);

        $akun = fn ($d) => $this->aksi('dimas', '/admin/aksi/pengguna', $d + ['name' => 'Staf', 'email' => 'staf@contoh.test', 'role' => 'designer', 'isActive' => 1]);
        $akun([])->assertJsonValidationErrors('password');
        $akun(['password' => 'rahasia-uji'])->assertOk();
        $akun(['password' => 'rahasia-uji', 'role' => 'admin', 'email' => 'b@contoh.test'])->assertOk();
        $this->assertSame('designer', User::firstWhere('email', 'b@contoh.test')->role);
        $akun(['userId' => 'u-rina'])->assertNotFound();
        $akun(['userId' => 'u-dimas', 'email' => 'dimas@contoh.test', 'isActive' => 0])->assertJsonValidationErrors('isActive');

        $this->aksi('dimas', '/admin/aksi/pengaturan', ['rekening' => ['bank' => 'BXX', 'nomor' => '12-34', 'nama' => 'Toko'], 'kebijakan' => "Satu\n\nDua", 'templatPesan' => 'File buram'])->assertOk();
        $this->assertSame([['Satu', 'Dua'], 'PrintSir Surakarta'], [Bacaan::toko()['kebijakan'], Bacaan::toko()['nama']]);
        $this->masuk('dimas')->get('/admin/pesanan/'.self::contoh(4, 5))->assertSee('File buram');
    }
}
