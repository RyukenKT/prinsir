<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Pages\Pesanan;
use App\Models\Order;
use App\Support\Bacaan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AntarmukaTest extends TestCase
{
    public static function peran(): array
    {
        return [['rina', '/katalog'], ['dimas', '/admin'], ['fajar', '/designer']];
    }

    #[DataProvider('peran')]
    public function test_u13_masuk_menuju_area_peran(string $id, string $tujuan): void
    {
        $this->post('/masuk', ['email' => $this->akun($id)->email, 'password' => DatabaseSeeder::PASSWORD])->assertRedirect($tujuan);
        $this->assertAuthenticated();
    }

    public function test_u14_password_salah(): void
    {
        $this->from('/masuk')->followingRedirects()->post('/masuk', ['email' => 'rina@contoh.test', 'password' => 'salah'])
            ->assertSee('Email atau password salah.');
        $this->assertGuest();
    }

    public function test_u03_katalog_perlu_login(): void
    {
        $this->get('/')->assertOk()->assertSee('cetak tanpa ribet.');
        $this->get('/katalog')->assertRedirect('/masuk');
        $this->get('/masuk')->assertSee('Masuk dulu untuk melihat semua produk.');
        $this->get('/admin')->assertRedirect('/masuk');
    }

    public function test_u04_lintas_peran_403(): void
    {
        $this->masuk('rina')->get('/admin')->assertForbidden();
        $this->get('/designer')->assertForbidden();
        $this->postJson('/admin/aksi/produk')->assertForbidden();
        $this->masuk('fajar')->get('/admin/pesanan')->assertForbidden();
        $this->postJson('/admin/aksi/pesanan/'.self::contoh(4, 4).'/pembayaran')->assertForbidden();
        $this->get('/katalog')->assertForbidden();
    }

    public function test_u05_u06_bukan_pemilik(): void
    {
        $this->masuk('rina')->get('/pesanan/'.self::contoh(4, 5))->assertNotFound();
        $this->masuk('fajar')->get('/designer/tugas/'.self::contoh(5, 1))->assertNotFound();
    }

    public function test_semua_halaman_customer_terbuka(): void
    {
        foreach (['rina', 'budi', 'sari', 'dewi'] as $id) {
            $this->masuk($id);
            foreach (['/katalog', '/pesan/print', '/pesan/stiker', '/pesan/banner', '/pesanan', '/chat', '/notifikasi'] as $url) {
                $this->get($url)->assertOk();
            }
            foreach (Bacaan::pesananCustomer("u-$id") as $o) {
                $this->get("/pesanan/{$o['orderId']}")->assertOk()->assertSee($o['orderStatus']->label());
            }
        }
        $this->get('/pesan/tidak-ada')->assertNotFound();
        $this->get('/pesanan')->assertSee('Belum ada pesanan');
    }

    public function test_semua_halaman_staf_terbuka(): void
    {
        $this->masuk('dimas');
        foreach (['', '/pesanan', '/live-chat', '/live-chat?tugas=semua', '/katalog-tarif', '/pengguna', '/pengaturan', '/notifikasi'] as $url) {
            $this->get("/admin$url")->assertOk();
        }
        foreach (Order::all() as $o) {
            $this->get("/admin/pesanan/{$o['orderId']}")->assertOk()->assertSee($o['orderCode']);
        }
        foreach (['fajar', 'putri'] as $id) {
            $this->masuk($id);
            foreach (['', '/menunggu-review', '/riwayat', '/live-chat', '/notifikasi'] as $url) {
                $this->get("/designer$url")->assertOk();
            }
            foreach (Bacaan::tugas("u-$id") as $o) {
                $this->get("/designer/tugas/{$o['orderId']}")->assertOk();
            }
        }
    }

    public function test_admin_mencari_dan_menyaring_pesanan(): void
    {
        $this->masuk('dimas');
        Livewire::test(Pesanan::class)->assertSee('20 pesanan')->set('cari', 'budi')->assertSee('5 pesanan')->set('status', 'new')->assertSee('1 pesanan')->set('cari', '%')->assertSee('0 pesanan');
        Livewire::test(Dashboard::class)->set('antrean', 'pembayaran')->assertSee(strtoupper(self::contoh(3, 12)))->assertSee(strtoupper(self::contoh(4, 4)))->assertDontSee(strtoupper(self::contoh(4, 5)))
            ->set('antrean', 'desain')->assertSee(strtoupper(self::contoh(5, 7)))->assertDontSee(strtoupper(self::contoh(5, 8)));
    }

    public function test_data_contoh_mencakup_14_status(): void
    {
        $this->assertCount(14, OrderStatus::cases());
        $this->assertCount(14, Order::pluck('orderStatus')->unique());
    }

    public function test_u10_customer_hanya_melihat_versi_yang_lolos(): void
    {
        foreach (Bacaan::pesananCustomer('u-sari') as $o) {
            $this->assertNotContains('returned', array_column($o['versions'], 'adminDecision'));
        }
        $this->masuk('sari')->get('/pesanan/'.self::contoh(3, 8))->assertDontSee('Tambah outline putih');
    }

    public function test_u11_kuota_habis_hanya_setujui(): void
    {
        $this->masuk('rina')->get('/pesanan/'.self::contoh(5, 1))
            ->assertSee('Setujui Desain')->assertSee('Kuota revisi habis')->assertDontSee('Ajukan Revisi');
        $this->get('/pesanan/'.self::contoh(4, 3))->assertSee('Ajukan Revisi');
    }

    public function test_u20_hanya_penawaran_khusus_bisa_ditolak(): void
    {
        $this->masuk('rina')->get('/pesanan/'.self::contoh(5, 3))->assertSee('Tolak Penawaran');
        $this->get('/pesanan/'.self::contoh(5, 4))->assertSee('Konfirmasi Harga')->assertDontSee('Tolak');
    }

    public function test_u15_u19_batas_baca_chat(): void
    {
        $umum = 'Stiker label 5 × 5 cm bisa selesai Sabtu';
        $this->masuk('rina')->getJson('/chat/pesan')->assertJsonCount(5, 'data')->assertSee('mau tanya');
        $this->masuk('budi')->getJson('/chat/pesan')->assertJsonCount(2, 'data')->assertDontSee('mau tanya');
        $this->masuk('dewi')->getJson('/chat/pesan')->assertJsonCount(0, 'data');

        // Fajar memegang 003, Putri memegang 001. Keduanya tidak melihat pesan umum dan tidak bisa membalas.
        $this->masuk('fajar')->get('/designer/tugas/'.self::contoh(4, 3))
            ->assertSee('Hijaunya tolong yang terang')->assertDontSee($umum)->assertDontSee('mau tanya')->assertDontSee('Tulis pesan')->assertDontSee('Rina Maharani');
        $this->getJson('/admin/aksi/chat/u-rina')->assertForbidden();
        $this->masuk('putri')->get('/designer/tugas/'.self::contoh(5, 1))->assertOk()->assertDontSee('Hijaunya tolong yang terang')->assertDontSee($umum);
    }

    public function test_designer_melihat_brief_customer(): void
    {
        foreach (Order::has('assignment')->with('brief', 'assignment')->get() as $o) {
            $halaman = $this->masuk(substr($o->assignment->designerId, 2))->get("/designer/tugas/$o->orderId")->assertOk()->assertSee('Brief dari customer')->assertSee($o->brief->description)->assertSee($o->brief->notes);
            $o->brief->referenceURL && $halaman->assertSee('/berkas/referensi/');
        }
    }

    public function test_designer_tidak_menerima_data_bayar_dan_kontak(): void
    {
        foreach (Bacaan::tugas('u-fajar') as $o) {
            $this->assertEmpty(array_intersect(['payments', 'quote', 'totalPrice', 'customerId', 'customerName'], array_keys($o)));
        }
    }

    public function test_staf_bisa_keluar(): void
    {
        $this->masuk('fajar')->post('/designer/logout')->assertRedirect();
        $this->assertGuest();
    }

    public function test_data_contoh_ditolak_di_production(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        $this->app->call([new DatabaseSeeder, 'run']);
    }

    public function test_arsip_v1_dan_pembayaran_tunai_tidak_disentuh(): void
    {
        $this->assertSame(0, DB::table('discussions')->count() + DB::table('discussion_messages')->count());
        $this->assertSame(['bank_transfer'], DB::table('payments')->distinct()->pluck('paymentMethod')->all());
    }
}
