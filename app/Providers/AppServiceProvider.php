<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Blade::directive('rupiah', fn ($n) => "<?php echo 'Rp '.number_format($n, 0, ',', '.'); ?>");
        Blade::directive('waktu', fn ($t) => "<?php echo ($t)->translatedFormat('j M Y, H.i'); ?>");
        Blade::directive('tanggal', fn ($t) => "<?php echo ($t)->translatedFormat('j M Y'); ?>");
    }
}
