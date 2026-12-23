<?php

namespace App\Services;

use App\Enums\OrderStatus as S;
use App\Models\AdminDesignReview;
use App\Models\DesignBrief;
use App\Models\DesignDeliverable;
use App\Models\DesignerAssignment;
use App\Models\DesignFile;
use App\Models\DesignReview;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PriceQuote;
use App\Models\Product;
use App\Models\Refund;
use App\Models\User;
use App\Support\Bacaan;
use App\Support\TandaAir;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Satu-satunya jalur perubahan status pesanan. Setiap aksi mengunci baris pesanan, memeriksa
 * status dan kepemilikan, lalu menulis riwayat dan notifikasi dalam transaksi yang sama.
 */
class Pesanan
{
    const BATAS_PESANAN = 500 * 1024 * 1024;

    private array $berkasBaru = [];

    /** Harga standar dari tarif server (HRG-01). $specs: opsi terpilih per grup, plus panjang dan lebar untuk produk per m². */
    public static function hitung(Product $p, array $specs, int $jumlah, bool $dibantu): array
    {
        $luas = $p->unit === 'm²' ? $specs['panjang'] * $specs['lebar'] : 1;
        $tambahan = $p->options->filter(fn ($o) => ($specs[$o->optionGroup] ?? null) === $o->label)->sum('extraPrice');
        $cetak = (int) round(($p->basePrice + $tambahan) * $luas * $jumlah);

        return ['satuan' => round($p->basePrice * $luas, 2), 'cetak' => $cetak, 'total' => $cetak + ($dibantu ? $p->designFee : 0)];
    }

    /** $kode hanya diisi seeder data contoh. */
    public function buat(User $customer, array $d, ?UploadedFile $file, ?UploadedFile $referensi = null, ?string $kode = null): Order
    {
        $produk = Product::with('options')->where('isAvailable', true)->findOrFail($d['productId']);
        $dibantu = $d['designService'] === 'assisted';
        $harga = self::hitung($produk, $d['specs'], $d['quantity'], $dibantu);
        $specs = [];
        if ($produk->unit === 'm²') {
            $specs[] = ['Ukuran', self::angka($d['specs']['panjang']).' × '.self::angka($d['specs']['lebar']).' m'];
        }
        foreach ($produk->options->pluck('optionGroup')->unique() as $grup) {
            $specs[] = [$grup, $d['specs'][$grup]];
        }
        if (filled($d['notes'] ?? null)) {
            $specs[] = ['Catatan', $d['notes']];
        }

        // Dua pesanan bersamaan bisa menghitung nomor yang sama. Kolom unik menolak salah satunya, lalu dicoba ulang.
        return retry(5, fn () => $this->transaksi(function () use ($customer, $d, $file, $referensi, $kode, $produk, $dibantu, $harga, $specs) {
            $awal = 'PS-'.now()->format('ymd').'-';
            $kode ??= $awal.sprintf('%03d', (int) substr((string) Order::where('orderCode', 'like', "$awal%")->orderByRaw('LENGTH(orderCode) DESC, orderCode DESC')->value('orderCode'), 10) + 1);
            $o = Order::create([
                'orderId' => strtolower($kode), 'orderCode' => $kode, 'customerId' => $customer->userId, 'totalPrice' => $harga['total'],
                'orderStatus' => S::New, 'designService' => $d['designService'], 'revisionQuota' => Bacaan::KUOTA, 'createdAt' => now(), 'updatedAt' => now(),
            ]);
            OrderItem::create(['orderId' => $o->orderId, 'productId' => $produk->productId, 'quantity' => $d['quantity'], 'price' => $harga['satuan'], 'subtotal' => $harga['cetak'], 'specs' => $specs]);

            if ($dibantu) {
                DesignBrief::create([
                    'orderId' => $o->orderId, 'description' => $d['brief']['description'], 'notes' => $d['brief']['ukuran'] ?? $specs[0][1],
                    'referenceURL' => $referensi ? $this->simpan($o, $referensi, 'reference') : null, 'createdAt' => now(),
                ]);
            } else {
                $this->tambahFile($o, $customer, $file);
            }
            $this->catat($o, null, S::New, $customer);
            $this->kabariAdmin($o, 'Pesanan baru', "{$customer->name} memesan {$produk->name}.");

            return $o;
        }), 0, fn ($e) => $e instanceof UniqueConstraintViolationException);
    }

    public function unggahUlang(string $id, User $customer, UploadedFile $file): void
    {
        $this->aksi($id, [S::NeedsReupload], function (Order $o) use ($customer, $file) {
            $this->tambahFile($o, $customer, $file);
            $this->pindah($o, S::New, $customer);
            $this->kabariAdmin($o, 'File pengganti masuk', "{$customer->name} mengunggah file baru.");
        }, $customer);
    }

    public function mintaUnggahUlang(string $id, User $admin, string $alasan): void
    {
        $this->aksi($id, [S::New], function (Order $o) use ($admin, $alasan) {
            $file = $o->files->last();
            abort_unless($file, 409, 'Pesanan jasa desain tidak memiliki file untuk diunggah ulang. Hubungi customer lewat Live Chat.');
            $file->update(['validationStatus' => 'invalid', 'validatedBy' => $admin->userId, 'validationNotes' => $alasan, 'validatedAt' => now()]);
            $this->pindah($o, S::NeedsReupload, $admin, $alasan);
            $this->kabari($o->customerId, $o, 'File perlu diunggah ulang', $alasan);
        });
    }

    /** @param  array{printCost:int,designCost?:int,notes?:?string}|null  $khusus  null berarti harga standar */
    public function loloskan(string $id, User $admin, ?array $khusus): void
    {
        $this->aksi($id, [S::New], function (Order $o) use ($admin, $khusus) {
            $item = $o->item;
            abort_if(! $khusus && $item->product->needsCustomQuote, 422, 'Produk ini memerlukan penawaran harga khusus.');
            $cetak = min((int) round($item->price * $item->quantity), $item->subtotal);
            $biaya = $khusus
                ? ['kind' => 'custom', 'printCost' => $khusus['printCost'], 'designCost' => $o->designService === 'assisted' ? $khusus['designCost'] : 0, 'optionCost' => 0, 'notes' => $khusus['notes'] ?? null]
                : ['kind' => 'standard', 'printCost' => $cetak, 'optionCost' => $item->subtotal - $cetak, 'designCost' => $o->totalPrice - $item->subtotal];
            PriceQuote::create($biaya + ['orderId' => $o->orderId, 'preparedBy' => $admin->userId, 'createdAt' => now()]);
            $o->totalPrice = $biaya['printCost'] + $biaya['optionCost'] + $biaya['designCost'];
            $o->files->last()?->update(['validationStatus' => 'valid', 'validatedBy' => $admin->userId, 'validatedAt' => now()]);
            $this->pindah($o, S::WaitingPriceConfirmation, $admin);
            $this->kabari($o->customerId, $o, $khusus ? 'Penawaran harga khusus' : 'Konfirmasi harga', 'Periksa rincian biaya sebelum membayar.');
        });
    }

    public function putuskanHarga(string $id, User $customer, bool $terima, ?string $catatan = null): void
    {
        $this->aksi($id, [S::WaitingPriceConfirmation], function (Order $o) use ($customer, $terima, $catatan) {
            $q = $o->quotes->last();
            abort_if(! $terima && $q->kind !== 'custom', 403, 'Harga standar tidak bisa ditolak.');
            abort_if($q->total !== $o->totalPrice, 409, 'Harga berubah. Muat ulang halaman.');
            $q->update(['decision' => $terima ? 'accepted' : 'rejected', 'decidedAt' => now(), 'decisionNote' => $catatan]);

            if ($terima) {
                $this->pindah($o, S::WaitingPayment, $customer);
                $this->kabari($o->customerId, $o, 'Menunggu pembayaran', 'Transfer penuh sebelum '.now()->addDay()->translatedFormat('j M Y, H.i').' WIB.');
            } else {
                $this->catatBatal($o, $customer, $catatan);
            }
        }, $customer);
    }

    /** Bukti baru selalu ditambahkan, tidak menimpa yang lama (BYR-02, FIL-02). */
    public function unggahBukti(string $id, User $customer, UploadedFile $bukti): void
    {
        $this->aksi($id, [S::WaitingPayment, S::PaymentRejected], function (Order $o) use ($customer, $bukti) {
            $q = $o->quotes->last();
            DB::table('policy_acceptances')->insertOrIgnore([
                'quoteId' => $q->quoteId, 'orderId' => $o->orderId, 'customerId' => $customer->userId,
                'policyText' => implode("\n", Bacaan::toko()['kebijakan']), 'revisionQuota' => Bacaan::KUOTA, 'acceptedAt' => now(),
            ]);
            Payment::create([
                'orderId' => $o->orderId, 'quoteId' => $q->quoteId, 'paymentMethod' => 'bank_transfer', 'amount' => $o->totalPrice,
                'proofURL' => $this->simpan($o, $bukti, 'proof'), 'proofUploadedAt' => now(), 'createdAt' => now(),
            ]);
            $this->pindah($o, S::PaymentVerification, $customer);
            $this->kabariAdmin($o, 'Bukti bayar masuk', "{$customer->name} mengunggah bukti transfer.");
        }, $customer);
    }

    public function sahkanBayar(string $id, User $admin, int $nominal): void
    {
        $this->aksi($id, [S::PaymentVerification], function (Order $o) use ($admin, $nominal) {
            throw_if($nominal !== $o->totalPrice, ValidationException::withMessages(['amount' => 'Nominal harus sama dengan tagihan. Tolak bukti bila jumlahnya berbeda.']));
            $o->payments->last()->update(['paymentStatus' => 'verified', 'verifiedBy' => $admin->userId, 'verifiedAt' => now(), 'paidAt' => now()]);
            $this->pindah($o, $o->designService === 'self' ? S::ReadyForProduction : S::Designing, $admin);
        });
    }

    public function tolakBayar(string $id, User $admin, string $alasan): void
    {
        $this->aksi($id, [S::PaymentVerification], function (Order $o) use ($admin, $alasan) {
            $o->payments->last()->update(['paymentStatus' => 'rejected', 'verifiedBy' => $admin->userId, 'verifiedAt' => now(), 'verificationNotes' => $alasan]);
            $this->pindah($o, S::PaymentRejected, $admin, $alasan);
            $this->kabari($o->customerId, $o, 'Bukti bayar ditolak', $alasan);
        });
    }

    /**
     * Belum dibayar: hanya setelah tenggat (BYR-04). Sudah dibayar: atas permintaan Customer, paling lambat Siap Produksi (D9).
     * $dana adalah jumlah pengembalian yang dilihat Admin saat menekan tombol.
     */
    public function batalkan(string $id, User $admin, ?string $alasan, int $dana): void
    {
        $this->aksi($id, [...Order::BELUM_BAYAR, ...Order::BISA_KEMBALI, S::ReadyForProduction], function (Order $o) use ($admin, $alasan, $dana) {
            if (in_array($o->orderStatus, Order::BELUM_BAYAR, true)) {
                abort_unless($o->quotes->last()->paymentDueAt->isPast(), 409, 'Batas pembayaran belum lewat.');
                $alasan ??= 'Pembayaran tidak masuk dalam 24 jam.';
            }
            throw_if(blank($alasan), ValidationException::withMessages(['reason' => 'Alasan wajib diisi.']));
            abort_if($o->danaKembali() !== $dana, 409, 'Jumlah pengembalian dana berubah. Muat ulang halaman.');
            $this->catatBatal($o, $admin, $alasan);
            $o->assignment && $this->kabari($o->assignment->designerId, $o, 'Pesanan dibatalkan', 'Hentikan pengerjaan desain ini.');
        });
    }

    /** Transfer dilakukan Admin di luar web. Jumlahnya dihitung server dan hanya bisa dicatat sekali. */
    public function catatPengembalian(string $id, User $admin, CarbonInterface $tanggal, ?string $referensi): void
    {
        $this->aksi($id, [S::Cancelled], function (Order $o) use ($admin, $tanggal, $referensi) {
            $dana = $o->danaKembali();
            abort_if($dana < 1 || $o->refund, 409, 'Tidak ada dana yang perlu dikembalikan.');
            Refund::create(['orderId' => $o->orderId, 'amount' => $dana, 'processedBy' => $admin->userId, 'transferredAt' => $tanggal, 'referenceNo' => $referensi]);
            $this->kabari($o->customerId, $o, 'Dana dikembalikan', 'Rp '.number_format($dana, 0, ',', '.').' sudah ditransfer ke rekeningmu.');
        });
    }

    /** Menugaskan, atau mengalihkan tugas ke Designer lain. Designer lama langsung kehilangan akses. */
    public function tugaskan(string $id, User $admin, User $designer, ?string $instruksi): void
    {
        $this->aksi($id, [S::Designing], function (Order $o) use ($admin, $designer, $instruksi) {
            abort_if($o->assignment?->designerId === $designer->userId, 409, 'Designer ini sudah memegang tugasnya.');
            $o->assignment?->update(['assignmentStatus' => 'cancelled']);
            DesignerAssignment::create(['orderId' => $o->orderId, 'designerId' => $designer->userId, 'assignedBy' => $admin->userId, 'instructions' => $instruksi, 'assignedAt' => now()]);
            $o->update(['designEta' => null]);
            $this->kabari($designer->userId, $o, 'Tugas baru', 'Isi estimasi selesai sebelum mengunggah desain.');
        });
    }

    public function isiEstimasi(string $id, User $designer, CarbonInterface $eta): void
    {
        $this->aksi($id, [S::Designing], function (Order $o) use ($eta) {
            $a = $o->assignment;
            $a->update(['assignmentStatus' => 'in_progress', 'startedAt' => $a->startedAt ?? now()]);
            DB::table('design_eta_history')->insert(['etaId' => (string) Str::ulid(), 'assignmentId' => $a->assignmentId, 'designEta' => $eta, 'changedAt' => now()]);
            $o->update(['designEta' => $eta]);
            $this->kabari($o->customerId, $o, 'Estimasi desain', 'Desain diperkirakan selesai '.$eta->translatedFormat('j M Y').'.');
        }, $designer);
    }

    public function unggahVersi(string $id, User $designer, UploadedFile $preview, UploadedFile $master, ?string $catatan): void
    {
        $this->aksi($id, [S::Designing], function (Order $o) use ($designer, $preview, $master, $catatan) {
            abort_unless($o->designEta, 409, 'Isi estimasi selesai terlebih dahulu.');
            $lokasi = $this->simpan($o, $preview, 'preview');
            try {
                $this->berkasBaru[] = TandaAir::untuk($lokasi);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['preview' => $e->getMessage()]);
            }
            $versi = DesignDeliverable::create([
                'orderId' => $o->orderId, 'designerId' => $designer->userId, 'versionNumber' => ($o->deliverables->last()?->versionNumber ?? 0) + 1,
                'fileName' => self::namaBerkas($master), 'previewURL' => $lokasi, 'masterURL' => $this->simpan($o, $master, 'master'),
                'notes' => $catatan, 'uploadedAt' => now(),
            ]);
            $this->pindah($o, S::AdminDesignReview, $designer);
            $this->kabariAdmin($o, 'Desain menunggu review', "{$designer->name} mengunggah v{$versi->versionNumber}.");
        }, $designer);
    }

    /** $alasan diisi berarti dikembalikan ke Designer. Tidak mengurangi kuota revisi Customer. */
    public function periksaDesain(string $id, User $admin, int $versi, ?string $alasan = null): void
    {
        $this->aksi($id, [S::AdminDesignReview], function (Order $o) use ($admin, $versi, $alasan) {
            $v = $this->versiTerbaru($o, $versi);
            AdminDesignReview::create(['deliverableId' => $v->deliverableId, 'adminId' => $admin->userId, 'decision' => $alasan ? 'returned' : 'passed', 'notes' => $alasan, 'reviewedAt' => now()]);
            $this->pindah($o, $alasan ? S::Designing : S::WaitingCustomerReview, $admin, $alasan);
            $alasan
                ? $this->kabari($o->assignment->designerId, $o, 'Perbaikan dari Admin', $alasan)
                : $this->kabari($o->customerId, $o, 'Desain siap ditinjau', "Periksa v$versi, lalu setujui atau ajukan revisi.");
        });
    }

    /** $catatan diisi berarti revisi. Kuota dihitung dari permintaan Customer saja (D4, D6). */
    public function tinjauDesain(string $id, User $customer, int $versi, ?string $catatan = null): void
    {
        $this->aksi($id, [S::WaitingCustomerReview], function (Order $o) use ($customer, $versi, $catatan) {
            $v = $this->versiTerbaru($o, $versi);
            abort_if($catatan && $o->sisaRevisi() < 1, 409, 'Kuota revisi habis, desain hanya bisa disetujui.');
            DesignReview::create(['deliverableId' => $v->deliverableId, 'customerId' => $customer->userId, 'reviewAction' => $catatan ? 'revision' : 'approved', 'comments' => $catatan, 'reviewedAt' => now()]);

            if ($catatan) {
                $this->pindah($o, S::Designing, $customer, $catatan);
                $this->kabari($o->assignment->designerId, $o, 'Permintaan revisi', $catatan);
            } else {
                DB::table('final_designs')->insert(['orderId' => $o->orderId, 'deliverableId' => $v->deliverableId, 'customerId' => $customer->userId, 'approvedAt' => now()]);
                $o->assignment->update(['assignmentStatus' => 'completed', 'completedAt' => now()]);
                $this->pindah($o, S::ReadyForProduction, $customer);
                $this->kabari($o->assignment->designerId, $o, 'Desain disetujui', "Customer menyetujui v$versi.");
            }
        }, $customer);
    }

    public function majukanProduksi(string $id, User $admin, S $ke): void
    {
        $dari = [S::InProduction->value => S::ReadyForProduction, S::ReadyForPickup->value => S::InProduction, S::Completed->value => S::ReadyForPickup][$ke->value];
        $this->aksi($id, [$dari], function (Order $o) use ($admin, $ke) {
            $this->pindah($o, $ke, $admin);
            $this->kabari($o->customerId, $o, ...match ($ke) {
                S::InProduction => ['Pesanan diproduksi', 'Pesananmu sedang dicetak.'],
                S::ReadyForPickup => ['Pesanan siap diambil', 'Tunjukkan kode pesanan ke kasir.'],
                S::Completed => ['Pesanan selesai', 'Terima kasih sudah memesan di PrintSir.'],
            });
        });
    }

    /** Bukan pemilik atau bukan pemegang tugas mendapat 404, sama dengan pesanan yang tidak ada. */
    private function aksi(string $id, array $dari, Closure $kerja, ?User $pelaku = null): void
    {
        $this->transaksi(function () use ($id, $dari, $kerja, $pelaku) {
            $o = Order::lockForUpdate()->findOrFail($id);
            abort_if($pelaku?->role === 'customer' && $o->customerId !== $pelaku->userId, 404);
            abort_if($pelaku?->role === 'designer' && $o->assignment?->designerId !== $pelaku->userId, 404);
            abort_unless(in_array($o->orderStatus, $dari, true), 409, 'Status pesanan sudah berubah. Muat ulang halaman.');
            $kerja($o);
        });
    }

    private function transaksi(Closure $kerja): mixed
    {
        $this->berkasBaru = [];
        try {
            return DB::transaction($kerja);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($this->berkasBaru);
            throw $e;
        }
    }

    private function pindah(Order $o, S $ke, User $pelaku, ?string $catatan = null): void
    {
        $dari = $o->orderStatus;
        $o->fill(['orderStatus' => $ke, 'updatedAt' => now()])->save();
        $this->catat($o, $dari, $ke, $pelaku, $catatan);
    }

    private function catat(Order $o, ?S $dari, S $ke, User $pelaku, ?string $catatan = null): void
    {
        OrderStatusHistory::create(['orderId' => $o->orderId, 'changedBy' => $pelaku->userId, 'previousStatus' => $dari?->value, 'newStatus' => $ke->value, 'notes' => $catatan, 'changedAt' => now()]);
    }

    private function catatBatal(Order $o, User $pelaku, ?string $alasan): void
    {
        DB::table('cancellations')->insert(['orderId' => $o->orderId, 'recordedBy' => $pelaku->userId, 'reason' => $alasan, 'previousStatus' => $o->orderStatus->value, 'cancelledAt' => now()]);
        $this->pindah($o, S::Cancelled, $pelaku, $alasan);
        $this->kabari($o->customerId, $o, 'Pesanan dibatalkan', $alasan ?? 'Penawaran harga ditolak.');
    }

    private function kabari(string $userId, Order $o, string $judul, string $pesan): void
    {
        Notification::create(['userId' => $userId, 'orderId' => $o->orderId, 'eventType' => $judul, 'message' => $pesan, 'createdAt' => now()]);
    }

    private function kabariAdmin(Order $o, string $judul, string $pesan): void
    {
        User::where('role', 'admin')->where('isActive', true)->pluck('userId')->each(fn ($id) => $this->kabari($id, $o, $judul, $pesan));
    }

    /** Versi yang diputuskan harus versi yang dilihat pengguna, bukan versi baru yang masuk di antaranya. */
    private function versiTerbaru(Order $o, int $versi): DesignDeliverable
    {
        $v = $o->deliverables->last();
        abort_unless($v?->versionNumber === $versi, 409, 'Versi desain sudah berubah. Muat ulang halaman.');

        return $v;
    }

    private function tambahFile(Order $o, User $pemilik, UploadedFile $file): void
    {
        DesignFile::create(['orderId' => $o->orderId, 'uploadedBy' => $pemilik->userId, 'fileName' => self::namaBerkas($file), 'fileURL' => $this->simpan($o, $file, 'file'), 'uploadedAt' => now()]);
    }

    private function simpan(Order $o, UploadedFile $file, string $field): string
    {
        $disk = Storage::disk('local');
        $folder = "pesanan/{$o->orderId}";
        $terpakai = array_sum(array_map($disk->size(...), $disk->allFiles($folder)));
        throw_if($terpakai + $file->getSize() > self::BATAS_PESANAN, ValidationException::withMessages([$field => 'Total file pesanan ini melebihi 500 MB.']));
        $lokasi = $disk->putFileAs($folder, $file, Str::random(40).'.'.strtolower($file->getClientOriginalExtension()));
        throw_unless($lokasi, RuntimeException::class, 'File gagal disimpan.');

        return $this->berkasBaru[] = $lokasi;
    }

    private static function namaBerkas(UploadedFile $f): string
    {
        return mb_substr($f->getClientOriginalName(), -255);
    }

    private static function angka(float|string $n): string
    {
        return str_replace('.', ',', (string) (float) $n);
    }
}
