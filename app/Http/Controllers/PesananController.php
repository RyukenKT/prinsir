<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus as S;
use App\Models\Product;
use App\Models\User;
use App\Rules\IsiBerkas;
use App\Services\Pesanan;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Validasi masukan untuk semua aksi pesanan. Aturan status dan kepemilikan ada di Services\Pesanan. */
class PesananController extends Controller
{
    const DESAIN = ['pdf', 'cdr', 'ai', 'psd', 'png', 'jpg'];

    const MAKS_KB = 50 * 1024;

    public function __construct(private Pesanan $layanan) {}

    // Customer

    public function simpan(Request $r): JsonResponse
    {
        $produk = Product::with('options')->where('isAvailable', true)->find((string) $r->input('productId')) ?? abort(404, 'Produk tidak tersedia.');
        $aturan = [
            'productId' => 'required|string', 'quantity' => 'required|integer|between:1,10000', 'notes' => 'nullable|string|max:500',
            'designService' => ['required', Rule::in($produk->designFee === null ? ['self'] : ['self', 'assisted'])],
            'file' => ['required_if:designService,self', 'file', 'max:'.self::MAKS_KB, new IsiBerkas(...self::DESAIN)],
            'reference' => ['nullable', 'file', 'max:'.self::MAKS_KB, new IsiBerkas(...self::DESAIN)],
            'brief.description' => 'required_if:designService,assisted|nullable|string|max:500',
            'brief.ukuran' => [Rule::requiredIf($r->input('designService') === 'assisted' && $produk->unit !== 'm²'), 'nullable', 'string', 'max:50'],
        ];
        foreach ($produk->options->groupBy('optionGroup') as $grup => $opsi) {
            // Nama grup dibuat Admin dan bisa memuat titik.
            $aturan['specs.'.str_replace('.', '\.', $grup)] = ['required', Rule::in($opsi->pluck('label'))];
        }
        if ($produk->unit === 'm²') {
            $aturan += ['specs.panjang' => 'required|numeric|decimal:0,1|between:0.5,50', 'specs.lebar' => 'required|numeric|decimal:0,1|between:0.5,50'];
        }
        $r->validate($aturan);
        $o = $this->layanan->buat($r->user(), $r->only(['productId', 'quantity', 'notes', 'designService', 'specs', 'brief']), $r->file('file'), $r->file('reference'));

        return $this->ke(route('pesanan.detail', $o->orderId));
    }

    public function file(Request $r, string $order): JsonResponse
    {
        $r->validate(['file' => ['required', 'file', 'max:'.self::MAKS_KB, new IsiBerkas(...self::DESAIN)]]);
        $this->layanan->unggahUlang($order, $r->user(), $r->file('file'));

        return $this->ke(route('pesanan.detail', $order));
    }

    public function harga(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['decision' => 'required|in:accepted,rejected', 'decisionNote' => 'nullable|string|max:500']);
        $this->layanan->putuskanHarga($order, $r->user(), $d['decision'] === 'accepted', $d['decisionNote'] ?? null);

        return $this->ke(route('pesanan.detail', $order));
    }

    public function bukti(Request $r, string $order): JsonResponse
    {
        // Batas ukuran bukti belum ditetapkan, jadi hanya dibatasi php.ini.
        $r->validate(['policyAccepted' => 'accepted', 'proof' => ['required', 'file', new IsiBerkas('jpg', 'png', 'pdf')]]);
        $this->layanan->unggahBukti($order, $r->user(), $r->file('proof'));

        return $this->ke(route('pesanan.detail', $order));
    }

    public function tinjau(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['reviewAction' => 'required|in:approved,revision', 'versionNumber' => 'required|integer', 'comments' => 'required_if:reviewAction,revision|nullable|string|max:1000']);
        $this->layanan->tinjauDesain($order, $r->user(), $d['versionNumber'], $d['reviewAction'] === 'revision' ? $d['comments'] : null);

        return $this->ke(route('pesanan.detail', $order));
    }

    // Admin

    public function review(Request $r, string $order): JsonResponse
    {
        $d = $r->validate([
            'decision' => 'required|in:passed,needs_reupload', 'kind' => 'nullable|in:custom',
            'printCost' => 'required_if:kind,custom|integer|between:0,999999999', 'designCost' => 'nullable|integer|between:0,999999999',
            'notes' => 'required_if:decision,needs_reupload|nullable|string|max:1000',
        ]);
        $d['decision'] === 'needs_reupload'
            ? $this->layanan->mintaUnggahUlang($order, $r->user(), $d['notes'])
            : $this->layanan->loloskan($order, $r->user(), isset($d['kind']) ? $d + ['designCost' => 0] : null);

        return $this->ke("/admin/pesanan/$order");
    }

    public function pembayaran(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['decision' => 'required|in:verified,rejected', 'amount' => 'required_if:decision,verified|integer', 'notes' => 'required_if:decision,rejected|nullable|string|max:1000']);
        $d['decision'] === 'verified'
            ? $this->layanan->sahkanBayar($order, $r->user(), $d['amount'])
            : $this->layanan->tolakBayar($order, $r->user(), $d['notes']);

        return $this->ke("/admin/pesanan/$order");
    }

    public function batal(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['reason' => 'nullable|string|max:1000', 'refund' => 'required|integer|min:0']);
        $this->layanan->batalkan($order, $r->user(), $d['reason'] ?? null, $d['refund']);

        return $this->ke("/admin/pesanan/$order");
    }

    public function pengembalian(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['transferredAt' => 'required|date_format:Y-m-d|before_or_equal:today', 'referenceNo' => 'nullable|string|max:100']);
        $this->layanan->catatPengembalian($order, $r->user(), CarbonImmutable::parse($d['transferredAt']), $d['referenceNo'] ?? null);

        return $this->ke("/admin/pesanan/$order");
    }

    public function penugasan(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['designerId' => ['required', Rule::exists('users', 'userId')->where('role', 'designer')->where('isActive', 1)], 'instructions' => 'nullable|string|max:1000']);
        $this->layanan->tugaskan($order, $r->user(), User::find($d['designerId']), $d['instructions'] ?? null);

        return $this->ke("/admin/pesanan/$order");
    }

    public function desain(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['decision' => 'required|in:passed,returned', 'versionNumber' => 'required|integer', 'notes' => 'required_if:decision,returned|nullable|string|max:1000']);
        $this->layanan->periksaDesain($order, $r->user(), $d['versionNumber'], $d['decision'] === 'returned' ? $d['notes'] : null);

        return $this->ke("/admin/pesanan/$order");
    }

    public function produksi(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['orderStatus' => 'required|in:in_production,ready_for_pickup,completed']);
        $this->layanan->majukanProduksi($order, $r->user(), S::from($d['orderStatus']));

        return $this->ke("/admin/pesanan/$order");
    }

    // Designer

    public function estimasi(Request $r, string $order): JsonResponse
    {
        $d = $r->validate(['designEta' => 'required|date_format:Y-m-d|after_or_equal:today']);
        $this->layanan->isiEstimasi($order, $r->user(), CarbonImmutable::parse($d['designEta']));

        return $this->ke("/designer/tugas/$order");
    }

    public function versi(Request $r, string $order): JsonResponse
    {
        $r->validate([
            // Batas piksel menjaga memori saat tanda air dibuat.
            'preview' => ['bail', 'required', 'file', 'max:'.self::MAKS_KB, new IsiBerkas('png', 'jpg'), 'dimensions:max_width=4000,max_height=4000'],
            'master' => ['required', 'file', 'max:'.self::MAKS_KB, new IsiBerkas('cdr', 'ai', 'pdf')],
            'notes' => 'nullable|string|max:500',
        ], ['preview.dimensions' => 'Preview harus gambar yang utuh, maksimal 4000 × 4000 piksel.']);
        $this->layanan->unggahVersi($order, $r->user(), $r->file('preview'), $r->file('master'), $r->input('notes'));

        return $this->ke("/designer/tugas/$order");
    }

    private function ke(string $url): JsonResponse
    {
        return response()->json(['redirect' => $url]);
    }
}
