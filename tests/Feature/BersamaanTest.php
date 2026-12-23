<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Proses terpisah berjalan sungguhan bersamaan, jadi data dibuat di luar transaksi tes. */
class BersamaanTest extends TestCase
{
    protected $connectionsToTransact = [];

    private function serempak(string ...$kode): array
    {
        $proses = array_map(fn ($k) => new Process([PHP_BINARY, 'artisan', 'tinker', '--execute',
            'config(["filesystems.disks.local.root" => storage_path("framework/testing/privat")]); time_sleep_until('.(ceil(microtime(true)) + 1).'); try { '.$k.'; echo "BERHASIL"; } catch (\Throwable $e) { echo "DITOLAK ", class_basename($e), " ", $e->getMessage(); }'], base_path()), $kode);
        array_map(fn ($p) => $p->start(), $proses);

        return array_map(fn ($p) => $p->wait() ?: $p->getOutput().$p->getErrorOutput(), $proses);
    }

    public function test_klik_ganda_hanya_satu_yang_berlaku(): void
    {
        $id = self::contoh(5, 4);
        $kode = "app(App\Services\Pesanan::class)->putuskanHarga('$id', App\Models\User::find('u-rina'), true)";
        $hasil = $this->serempak($kode, $kode, $kode);
        $this->assertCount(1, array_filter($hasil, fn ($h) => str_contains($h, 'BERHASIL')), implode("\n", $hasil));
        $this->assertSame(1, DB::table('order_status_history')->where(['orderId' => $id, 'newStatus' => 'waiting_payment'])->count());
    }

    public function test_pesanan_serempak_mendapat_kode_berbeda(): void
    {
        $sebelum = Order::count();
        $kode = 'app(App\Services\Pesanan::class)->buat(App\Models\User::find("u-dewi"), ["productId" => "banner", "quantity" => 1, "designService" => "assisted", "specs" => ["panjang" => 1, "lebar" => 1, "Bahan" => "Flexi 280 gsm", "Finishing" => "Tanpa"], "brief" => ["description" => "x"]], null)';
        $hasil = $this->serempak($kode, $kode, $kode);
        $this->assertCount(3, array_filter($hasil, fn ($h) => str_contains($h, 'BERHASIL')), implode("\n", $hasil));
        $this->assertSame($sebelum + 3, Order::count());
        Order::where('customerId', 'u-dewi')->pluck('orderId')->each(function ($id) {
            foreach (['notifications', 'order_status_history', 'design_briefs', 'order_items', 'orders'] as $t) {
                DB::table($t)->where('orderId', $id)->delete();
            }
        });
    }

    public function test_thread_pertama_serempak_tetap_satu(): void
    {
        $kode = 'App\Models\ChatThread::createOrFirst(["customerId" => "u-dewi"], ["createdAt" => now()])';
        $hasil = $this->serempak($kode, $kode, $kode);
        $this->assertCount(3, array_filter($hasil, fn ($h) => str_contains($h, 'BERHASIL')), implode("\n", $hasil));
        $this->assertSame(1, DB::table('chat_threads')->where('customerId', 'u-dewi')->delete());
    }
}
