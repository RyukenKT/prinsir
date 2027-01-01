<?php

namespace App\Support;

use App\Enums\OrderStatus as S;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\DesignDeliverable;
use App\Models\DesignerAssignment;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

/** Semua data yang dikirim ke tampilan, sudah disaring menurut peran. */
class Bacaan
{
    const KUOTA = 3;

    const RELASI = ['customer', 'item.product', 'brief', 'files', 'quotes', 'payments', 'assignment.designer', 'cancellation', 'deliverables.adminReview', 'deliverables.customerReview', 'history.pelaku'];

    /** Ukuran kertas baku untuk kartu katalog. */
    const DIMENSI = ['A4' => '21 × 29,7 cm', 'F4' => '21,5 × 33 cm', 'A3' => '29,7 × 42 cm', 'A3+' => '32 × 48 cm'];

    /** Foto per ukuran untuk tiga produk awal. Produk lain memakai imageURL-nya. */
    const FOTO = [
        'print|A4' => 'hero-card-print', 'print|F4' => 'card-print-f4', 'print|A3' => 'card-print-a3', 'stiker|A4' => 'card-stiker-a4', 'stiker|A3+' => 'hero-card-sticker',
        'banner|1' => 'hero-card-banner', 'banner|2' => 'card-banner-2x1', 'banner|3' => 'card-banner-3x1',
    ];

    public static function toko(): array
    {
        return (json_decode((string) DB::table('store_settings')->where('settingKey', 'toko')->value('settingValue'), true) ?? []) + [
            'nama' => 'PrintSir', 'jam' => '08.00 – 21.00', 'rekening' => ['bank' => 'Rekening belum diatur', 'nomor' => '-', 'nama' => '-'], 'templatPesan' => '',
            'kebijakan' => [
                'Pesanan bisa dibatalkan di halaman detail pesanan selama belum dibayar.',
                'Setelah dibayar, pesanan tidak bisa dibatalkan dan dana tidak dikembalikan.',
                'Jasa desain mencakup 3 kali revisi. Setelah kuota habis, desain hanya bisa disetujui.',
            ],
        ];
    }

    public static function produk(): Collection
    {
        return Product::with('options')->orderBy('createdAt')->orderBy('productId')->get()->map(fn ($p) => [
            'productId' => $p->productId, 'name' => $p->name, 'category' => $p->category ?? $p->name, 'description' => $p->description,
            'perMeter' => $p->unit === 'm²', 'unit' => $p->unit === 'm²' ? 'pcs' : $p->unit, 'satuan' => "per {$p->unit}",
            'basePrice' => $p->basePrice, 'designFee' => $p->designFee, 'needsCustomQuote' => $p->needsCustomQuote, 'isAvailable' => $p->isAvailable,
            'imageURL' => $p->imageURL ?? '/img/tanpa-foto.svg',
            'options' => $p->options->groupBy('optionGroup')->map(fn ($g) => $g->pluck('extraPrice', 'label')->all())->all(),
        ]);
    }

    /** Kartu katalog: satu per ukuran (frame 3432). */
    public static function katalog(): Collection
    {
        return self::produk()->where('isAvailable', true)->flatMap(function ($p) {
            $varian = $p['perMeter'] ? [1, 2, 3] : array_keys($p['options']['Ukuran'] ?? ['' => 0]);

            return array_map(fn ($u) => [
                'kategori' => $p['category'], 'satuan' => $p['unit'],
                'nama' => trim($p['name'].' '.($p['perMeter'] ? "{$u}×1 m" : $u)),
                'ukuran' => $p['perMeter'] ? (string) array_key_first(reset($p['options']) ?: ['' => 0]) : (self::DIMENSI[$u] ?? ''),
                'harga' => $p['perMeter'] ? $p['basePrice'] * $u : $p['basePrice'] + ($p['options']['Ukuran'][$u] ?? 0),
                'foto' => isset(self::FOTO["{$p['productId']}|$u"]) ? '/img/'.self::FOTO["{$p['productId']}|$u"].'.jpg' : $p['imageURL'],
                'url' => route('pesanan.buat', ['product' => $p['productId']] + ($p['perMeter'] ? ['panjang' => $u, 'lebar' => 1] : ($u === '' ? [] : ['Ukuran' => $u]))),
            ], $varian);
        })->values();
    }

    public static function query(): Builder
    {
        return Order::with(self::RELASI);
    }

    /** Lengkap, hanya untuk Admin. */
    public static function bentuk(Order $o): array
    {
        $item = $o->item;
        $specs = collect($item->specs)->mapWithKeys(fn ($s) => [$s[0] => $s[1]])->all();
        $q = $o->quotes->last();
        $file = $o->files->last();

        return [
            'orderId' => $o->orderId, 'orderCode' => $o->orderCode, 'customerId' => $o->customerId, 'customerName' => $o->customer->name,
            'judul' => trim($item->product->name.' '.($specs['Ukuran'] ?? '')), 'quantity' => $item->quantity, 'unit' => $item->product->unit === 'm²' ? 'pcs' : $item->product->unit,
            'specs' => $specs, 'needsCustomQuote' => $item->product->needsCustomQuote, 'designService' => $o->designService, 'orderStatus' => $o->orderStatus,
            'totalPrice' => $o->totalPrice, 'createdAt' => $o->createdAt, 'updatedAt' => $o->updatedAt,
            'quote' => $q?->only(['kind', 'printCost', 'designCost', 'optionCost', 'total', 'notes', 'paymentDueAt']),
            'lewatTenggat' => in_array($o->orderStatus, Order::BELUM_BAYAR) && $q->paymentDueAt->isPast(),
            'alasanBatal' => $o->cancellation?->reason,
            'brief' => $o->brief ? ['description' => $o->brief->description, 'ukuran' => $o->brief->notes, 'references' => $o->brief->referenceURL ? [['url' => self::tautan('referensi', $o->brief->briefId), 'gambar' => self::gambar($o->brief->referenceURL)]] : []] : null,
            'file' => $file ? ['fileName' => $file->fileName, 'ukuran' => self::ukuran($file->fileURL), 'validationNotes' => $o->files->whereNotNull('validationNotes')->last()?->validationNotes, 'url' => self::tautan('desain', $file->fileId)] : null,
            'payments' => $o->payments->values()->map(fn ($p, $i) => ['fileName' => 'Bukti '.($i + 1).'.'.pathinfo($p->proofURL, PATHINFO_EXTENSION), 'url' => self::tautan('bukti', $p->paymentId), 'gambar' => self::gambar($p->proofURL)] + $p->only(['amount', 'paymentStatus', 'verificationNotes', 'proofUploadedAt']))->all(),
            'designerId' => $o->assignment?->designerId, 'designerName' => $o->assignment?->designer->name, 'instructions' => $o->assignment?->instructions, 'designEta' => $o->designEta, 'estimatedCompletion' => $o->estimatedCompletion,
            'versions' => $o->deliverables->map(fn ($d) => self::versi($d))->all(),
            'history' => $o->history->map(fn ($h) => ['status' => S::from($h->newStatus), 'changedAt' => $h->changedAt, 'aktor' => $h->pelaku ? ucfirst($h->pelaku->role) : 'Sistem', 'notes' => $h->notes])->all(),
            'revisiTerpakai' => $o->revisionQuota - $o->sisaRevisi(), 'sisaRevisi' => $o->sisaRevisi(),
        ];
    }

    private static function versi(DesignDeliverable $d): array
    {
        return $d->only(['versionNumber', 'notes', 'uploadedAt']) + [
            'previewURL' => self::tautan('preview', $d->deliverableId), 'masterURL' => self::tautan('master', $d->deliverableId), 'masterName' => $d->fileName,
            'adminDecision' => $d->adminReview?->decision ?? 'pending', 'adminNotes' => $d->adminReview?->notes,
            'customerAction' => $d->customerReview?->reviewAction, 'comments' => $d->customerReview?->comments,
        ];
    }

    /** Customer: hanya miliknya, hanya preview yang diloloskan Admin, tanpa master dan catatan internal (DSN-02, D8). */
    public static function pesananCustomer(string $userId): Collection
    {
        return self::query()->where('customerId', $userId)->latest('updatedAt')->get()->map(self::untukCustomer(...));
    }

    public static function untukCustomer(Order $o): array
    {
        $b = self::bentuk($o);
        $b['versions'] = collect($b['versions'])->where('adminDecision', 'passed')->map(fn ($v) => array_diff_key($v, array_flip(['masterURL', 'masterName', 'adminNotes'])))->values()->all();
        $b['history'] = array_map(fn ($h) => array_diff_key($h, ['notes' => 1]), $b['history']);

        return array_diff_key($b, array_flip(['instructions', 'designerId', 'designerName']));
    }

    /** Designer: hanya tugasnya, tanpa pembayaran, harga, atau identitas customer (D8). */
    public static function tugas(string $userId): Collection
    {
        return self::query()->tugas($userId)->orderBy('createdAt')->get()->map(self::untukDesigner(...));
    }

    public static function untukDesigner(Order $o): array
    {
        return array_diff_key(self::bentuk($o), array_flip(['payments', 'quote', 'totalPrice', 'customerId', 'customerName', 'file', 'history', 'lewatTenggat', 'needsCustomQuote', 'alasanBatal']));
    }

    /** Bentuk satu pesan sesuai docs/kontrak-integrasi.md. Admin tampil tanpa nama. */
    public static function pesan(ChatMessage $m, User $pembaca): array
    {
        return [
            'messageId' => $m->messageId, 'dariSaya' => $m->senderId === $pembaca->userId,
            'pengirim' => match (true) {
                $m->sender->role === 'admin' => 'Admin', $pembaca->role === 'designer' => 'Customer', default => $m->sender->name
            },
            'message' => $m->message,
            'order' => $m->order ? ['orderId' => $m->orderId, 'orderCode' => $m->order->orderCode, 'judul' => $m->order->item->product->name] : null,
            'attachmentURL' => $m->attachmentURL ? self::tautan('lampiran', $m->messageId) : null,
            'sentAt' => $m->sentAt->format('Y-m-d\TH:i:s.uP'),
            'dibaca' => $m->senderId === $pembaca->userId || $m->reads->contains('userId', $pembaca->userId),
        ];
    }

    public static function chatTugas(string $orderId, User $designer): Collection
    {
        return ChatMessage::terlihatOleh($designer)->where('orderId', $orderId)->with(['sender', 'order.item.product', 'reads'])
            ->orderBy('sentAt')->orderBy('messageId')->get()->map(fn ($m) => self::pesan($m, $designer));
    }

    public static function chatBelumDibaca(User $u): int
    {
        return ChatMessage::terlihatOleh($u)->belumDibaca($u)->count();
    }

    /** Daftar percakapan Admin, terbaru di atas. */
    public static function percakapan(User $admin): Collection
    {
        return ChatThread::whereNotNull('customerId')->whereHas('messages')->with(['customer', 'messages' => fn ($q) => $q->latest('sentAt')->latest('messageId')->limit(1)])
            ->withCount(['messages as belumDibaca' => fn ($q) => $q->belumDibaca($admin)])
            ->withMax('messages as terakhirPada', 'sentAt')->orderByDesc('terakhirPada')->limit(200)->get()
            ->map(fn ($t) => ['customerId' => $t->customerId, 'nama' => $t->customer->name, 'inisial' => $t->customer->inisial(), 'belumDibaca' => $t->belumDibaca,
                'terakhir' => ['message' => $t->messages[0]->message, 'dariSaya' => $t->messages[0]->senderId === $admin->userId]]);
    }

    public static function chatTugasBelumDibaca(User $u): int
    {
        return ChatMessage::internal($u)->belumDibaca($u)->count();
    }

    /** Chat Admin–Designer: tugas yang masih terbuka atau sudah punya pesan, percakapan terbaru di atas. */
    public static function percakapanTugas(User $u): Collection
    {
        return DesignerAssignment::berlaku($u)
            ->where(fn ($q) => $q->has('messages')->orWhere(fn ($q) => $q->where('assignmentStatus', '<>', 'completed')->whereRelation('order', 'orderStatus', '<>', S::Cancelled)))
            ->with(['designer', 'order.item.product', 'messages' => fn ($q) => $q->latest('sentAt')->latest('messageId')->limit(1)])
            ->withCount(['messages as belumDibaca' => fn ($q) => $q->belumDibaca($u)])
            ->withMax('messages as terakhirPada', 'sentAt')->orderByDesc('terakhirPada')->latest('assignedAt')->limit(200)->get()
            ->map(fn ($a) => ['orderId' => $a->orderId, 'orderCode' => $a->order->orderCode, 'judul' => $a->order->item->product->name, 'designer' => $a->designer->name,
                'terbuka' => $a->terbuka(), 'belumDibaca' => $a->belumDibaca,
                'terakhir' => ($m = $a->messages->first()) ? ($m->senderId === $u->userId ? 'Anda: ' : '').$m->message : null]);
    }

    public static function notifikasi(User $u): Collection
    {
        return Notification::where('userId', $u->userId)->latest('createdAt')->latest('notificationId')->limit(100)->get()->map(fn ($n) => [
            'url' => route('notifikasi.buka', $n->notificationId), 'orderCode' => strtoupper((string) $n->orderId), 'judul' => $n->eventType,
            'message' => $n->message, 'createdAt' => $n->createdAt, 'dibaca' => (bool) $n->readAt,
        ]);
    }

    public static function notifikasiBaru(User $u): int
    {
        return Notification::where('userId', $u->userId)->whereNull('readAt')->count();
    }

    /** Berlaku 30–60 menit dan sama selama setengah jam, supaya polling chat tidak memuat ulang gambar. */
    public static function tautan(string $jenis, string $id): string
    {
        return URL::temporarySignedRoute('berkas', now()->floorMinutes(30)->addHour(), [$jenis, $id]);
    }

    private static function gambar(string $lokasi): bool
    {
        return in_array(pathinfo($lokasi, PATHINFO_EXTENSION), ['png', 'jpg', 'jpeg']);
    }

    private static function ukuran(string $lokasi): string
    {
        $disk = Storage::disk('local');

        return $disk->exists($lokasi) ? str_replace('.', ',', (string) max(0.1, round($disk->size($lokasi) / 1048576, 1))).' MB' : 'file tidak ditemukan';
    }
}
