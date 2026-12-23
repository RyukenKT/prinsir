<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\DesignBrief;
use App\Models\DesignDeliverable;
use App\Models\DesignFile;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\TandaAir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** File privat. Tautan bertanda tangan saja tidak cukup: sesi dan hak akses diperiksa lagi setiap kali dibuka. */
class BerkasController extends Controller
{
    public function __invoke(Request $r, string $jenis, string $id)
    {
        $u = $r->user();
        abort_unless($u->isActive, 403);
        [$lokasi, $nama, $boleh] = match ($jenis) {
            'desain' => $this->milikPesanan(DesignFile::findOrFail($id), 'fileURL', $u, ['customer']),
            'referensi' => $this->milikPesanan(DesignBrief::findOrFail($id), 'referenceURL', $u, ['customer', 'designer']),
            'bukti' => $this->milikPesanan(Payment::findOrFail($id), 'proofURL', $u, ['customer']),
            'preview' => $this->milikPesanan($v = DesignDeliverable::findOrFail($id), 'previewURL', $u, $v->adminReview?->decision === 'passed' ? ['customer', 'designer'] : ['designer']),
            // Customer hanya mendapat preview bertanda air, tidak pernah master (D8).
            'master' => $this->milikPesanan(DesignDeliverable::findOrFail($id), 'masterURL', $u, ['designer']),
            'lampiran' => [($m = ChatMessage::terlihatOleh($u)->findOrFail($id))->attachmentURL, null, true],
            default => abort(404),
        };
        abort_unless($boleh && $lokasi && Storage::disk('local')->exists($lokasi), 404);
        $lokasi = $jenis === 'preview' && $u->role === 'customer' ? TandaAir::untuk($lokasi) : $lokasi;
        $akhiran = pathinfo($lokasi, PATHINFO_EXTENSION);
        $tampil = in_array($akhiran, ['png', 'jpg', 'jpeg', 'pdf']) && $jenis !== 'master' && $jenis !== 'desain';

        return Storage::disk('local')->response($lokasi, $nama ?? "$jenis.$akhiran", ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=1800'], $tampil ? 'inline' : 'attachment');
    }

    /** Admin selalu boleh. $peran: peran lain yang boleh bila pesanan itu miliknya atau tugasnya. */
    private function milikPesanan($baris, string $kolom, User $u, array $peran): array
    {
        $boleh = $u->role === 'admin' || (in_array($u->role, $peran) && Order::whereKey($baris->orderId)
            ->when($u->role === 'customer', fn ($q) => $q->where('customerId', $u->userId), fn ($q) => $q->tugas($u->userId))->exists());

        return [$baris->$kolom, $kolom === 'fileURL' || $kolom === 'masterURL' ? $baris->fileName : null, $boleh];
    }
}
