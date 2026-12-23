<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class PasangDatabase extends Command
{
    protected $signature = 'printsir:pasang {--contoh : Isi akun dan pesanan contoh} {--ulang : Buat ulang, hanya untuk database berakhiran _test}';

    protected $description = 'Membuat database PrintSir v2 dari database/printsir_v2.sql';

    public function handle(): int
    {
        $nama = config('database.connections.mysql.database');
        if (! preg_match('/^\w+$/', $nama)) {
            return $this->gagal('Nama database hanya boleh huruf, angka, dan garis bawah.');
        }
        config(['database.connections.pemasang' => ['database' => null] + config('database.connections.mysql')]);
        $db = DB::connection('pemasang');

        if ($this->option('ulang')) {
            if (! str_ends_with($nama, '_test')) {
                return $this->gagal('--ulang menghapus isi database, jadi hanya boleh untuk nama berakhiran _test.');
            }
            $db->unprepared("DROP DATABASE IF EXISTS `$nama`");
        }
        if ($db->select('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?', [$nama])) {
            return $this->gagal("Database $nama sudah ada. Tidak ada yang diubah.");
        }

        try {
            foreach ($this->pernyataan(str_replace('printsir_v2;', "$nama;", str_replace('DATABASE printsir_v2 ', "DATABASE $nama ", file_get_contents(database_path('printsir_v2.sql'))))) as $sql) {
                $db->unprepared($sql);
            }
            $tabel = $db->scalar("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_type = 'BASE TABLE'", [$nama]);
            $trigger = $db->scalar('SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = ?', [$nama]);
            throw_unless($tabel == 27 && $trigger == 4, \RuntimeException::class, "Hasil tidak lengkap: $tabel tabel, $trigger trigger.");
        } catch (Throwable $e) {
            // Database ini baru dibuat oleh perintah yang sama, jadi aman dibersihkan.
            $db->unprepared("DROP DATABASE IF EXISTS `$nama`");

            return $this->gagal($e->getMessage());
        } finally {
            DB::purge('pemasang');
        }
        is_link(public_path('storage')) || $this->callSilently('storage:link');
        $this->info("Database $nama siap: 27 tabel, 4 trigger.");

        return $this->option('contoh') ? $this->call('db:seed', ['--force' => $this->laravel->runningUnitTests()]) : self::SUCCESS;
    }

    /** PDO tidak mengenal DELIMITER, jadi berkas dipecah di sini. */
    private function pernyataan(string $sql): array
    {
        $hasil = [];
        $batas = ';';
        $isi = '';
        foreach (preg_split('/\R/', $sql) as $baris) {
            if (preg_match('/^DELIMITER (\S+)/', $baris, $m)) {
                $batas = $m[1];
            } elseif (! str_starts_with(trim($baris), '--')) {
                $isi .= $baris."\n";
                if (str_ends_with(rtrim($baris), $batas)) {
                    $hasil[] = substr(rtrim($isi), 0, -strlen($batas));
                    $isi = '';
                }
            }
        }

        // SELECT di berkas ini hanya laporan untuk klien interaktif.
        return array_filter($hasil, fn ($s) => ! preg_match('/^\s*SELECT\b/i', $s));
    }

    private function gagal(string $pesan): int
    {
        $this->error($pesan);

        return self::FAILURE;
    }
}
