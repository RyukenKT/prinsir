<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/** Salinan preview bertanda air untuk Customer. Berkas asli tidak pernah dikirim ke Customer (D8). */
class TandaAir
{
    const LEBAR = 1600;

    /** Lokasi salinan di disk privat, dibuat sekali lalu dipakai ulang. */
    public static function untuk(string $lokasi): string
    {
        $disk = Storage::disk('local');
        $salinan = "$lokasi.tanda-air.jpg";
        if ($disk->exists($salinan)) {
            return $salinan;
        }
        $asli = @imagecreatefromstring((string) $disk->get($lokasi));
        throw_unless($asli, RuntimeException::class, 'Gambar preview tidak bisa dibaca.');
        $skala = min(1, self::LEBAR / max(imagesx($asli), imagesy($asli)));
        [$l, $t] = [max(1, (int) (imagesx($asli) * $skala)), max(1, (int) (imagesy($asli) * $skala))];
        $kanvas = imagecreatetruecolor($l, $t);
        imagefill($kanvas, 0, 0, imagecolorallocate($kanvas, 255, 255, 255));
        imagecopyresampled($kanvas, $asli, 0, 0, 0, 0, $l, $t, imagesx($asli), imagesy($asli));

        $cap = self::cap(max(60, intdiv($l, 3)));
        for ($y = 0, $baris = 0; $y < $t; $y += imagesy($cap), $baris++) {
            for ($x = $baris % 2 ? -intdiv(imagesx($cap), 2) : 0; $x < $l; $x += imagesx($cap)) {
                imagecopy($kanvas, $cap, $x, $y, 0, 0, imagesx($cap), imagesy($cap));
            }
        }
        ob_start();
        imagejpeg($kanvas, null, 82);
        throw_unless($disk->put($salinan, ob_get_clean()), RuntimeException::class, 'Preview gagal disimpan.');

        return $salinan;
    }

    private static function cap(int $lebar)
    {
        $teks = 'PrintSir PREVIEW';
        $g = imagecreatetruecolor(strlen($teks) * 9 + 14, 22);
        imagealphablending($g, false);
        $bening = imagecolorallocatealpha($g, 255, 255, 255, 127);
        imagefill($g, 0, 0, $bening);
        // Dua warna supaya terbaca di desain terang maupun gelap.
        imagestring($g, 5, 8, 4, $teks, imagecolorallocatealpha($g, 0, 0, 0, 75));
        imagestring($g, 5, 7, 3, $teks, imagecolorallocatealpha($g, 255, 255, 255, 45));

        $g = imagescale($g, $lebar, -1, IMG_BICUBIC);
        imagealphablending($g, false);

        return imagerotate($g, 25, imagecolorallocatealpha($g, 255, 255, 255, 127));
    }
}
