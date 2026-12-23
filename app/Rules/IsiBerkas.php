<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** Ekstensi harus diizinkan dan byte awal harus cocok. MIME bawaan PHP tidak mengenali CDR dan AI dengan konsisten. */
class IsiBerkas implements ValidationRule
{
    const TANDA = [
        'pdf' => ['%PDF'], 'ai' => ['%PDF', '%!PS', "\xC5\xD0\xD3\xC6"], 'psd' => ['8BPS'], 'cdr' => ['RIFF', "PK\x03\x04"],
        'png' => ["\x89PNG\r\n"], 'jpg' => ["\xFF\xD8\xFF"], 'jpeg' => ["\xFF\xD8\xFF"],
    ];

    private array $format;

    public function __construct(string ...$format)
    {
        $this->format = in_array('jpg', $format) ? [...$format, 'jpeg'] : $format;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $akhiran = $value instanceof UploadedFile ? strtolower($value->getClientOriginalExtension()) : '';
        $awal = $value instanceof UploadedFile && $value->isValid() ? (string) file_get_contents($value->getRealPath(), length: 1024) : '';
        // PDF boleh didahului beberapa byte lain.
        $cocok = fn ($t) => $akhiran === 'pdf' ? str_contains($awal, $t) : str_starts_with($awal, $t);

        if (! in_array($akhiran, $this->format) || ! array_filter(self::TANDA[$akhiran], $cocok)) {
            $fail('Format file tidak didukung. Gunakan '.strtoupper(implode(', ', array_diff($this->format, ['jpeg']))).'.');
        }
    }
}
