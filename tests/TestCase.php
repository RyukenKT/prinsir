<?php

namespace Tests;

use App\Models\Order;
use App\Models\User;
use App\Services\Pesanan;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

/** Database printsir_v2_test dibuat ulang sekali per proses, lalu tiap tes dibatalkan lewat transaksi. */
abstract class TestCase extends BaseTestCase
{
    use DatabaseTransactions;

    private static bool $siap = false;

    public function createApplication()
    {
        $app = parent::createApplication();
        config(['filesystems.disks.local.root' => $folder = storage_path('framework/testing/privat'), 'filesystems.disks.public.root' => storage_path('framework/testing/publik')]);
        if (! self::$siap) {
            File::deleteDirectory($folder);
            if ($app[Kernel::class]->call('printsir:pasang', ['--ulang' => true, '--contoh' => true]) !== 0) {
                exit("Database tes gagal dibuat:\n".$app[Kernel::class]->output());
            }
            self::$siap = true;
        }

        return $app;
    }

    protected function akun(string $id): User
    {
        return User::find("u-$id");
    }

    protected function masuk(string $id): static
    {
        $this->app['auth']->forgetGuards();

        return $this->actingAs($this->akun($id));
    }

    protected static function contoh(int $hari, int $nomor): string
    {
        return strtolower(DatabaseSeeder::kode($hari, $nomor));
    }

    protected function masukan(array $ubah = []): array
    {
        return array_replace(['productId' => 'banner', 'quantity' => 1, 'designService' => 'self', 'specs' => ['panjang' => 2, 'lebar' => 1, 'Bahan' => 'Flexi 280 gsm', 'Finishing' => 'Tanpa'], 'file' => DatabaseSeeder::berkas('desain.pdf')], $ubah);
    }

    /** Pesanan baru yang sudah dibayar lunas: mandiri → ready_for_production, dibantu → designing milik Fajar dengan estimasi. */
    protected function lunas(bool $dibantu, string $customer = 'dewi'): Order
    {
        $l = app(Pesanan::class);
        [$c, $a, $d] = [$this->akun($customer), $this->akun('dimas'), $this->akun('fajar')];
        $m = $this->masukan($dibantu ? ['designService' => 'assisted', 'brief' => ['description' => 'Banner toko']] : []);
        $id = $l->buat($c, $m, $dibantu ? null : $m['file'])->orderId;
        $l->loloskan($id, $a, null);
        $l->putuskanHarga($id, $c, true);
        $l->unggahBukti($id, $c, DatabaseSeeder::berkas('bukti.png'));
        $l->sahkanBayar($id, $a, Order::find($id)->totalPrice);
        if ($dibantu) {
            $l->tugaskan($id, $a, $d, null);
            $l->isiEstimasi($id, $d, today()->addDay());
        }

        return Order::find($id);
    }
}
