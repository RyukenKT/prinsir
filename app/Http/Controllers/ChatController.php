<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\DesignerAssignment;
use App\Models\Order;
use App\Models\User;
use App\Rules\IsiBerkas;
use App\Support\Bacaan;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Satu percakapan per Customer, dan satu percakapan internal Admin–Designer per tugas. */
class ChatController extends Controller
{
    const PER_HALAMAN = 50;

    public function pesan(Request $r): JsonResponse
    {
        $q = ChatMessage::terlihatOleh($r->user())->whereRelation('thread', $this->ruang($r));
        if ($r->filled('sebelum')) {
            $batas = (clone $q)->findOrFail($r->string('sebelum'));
            $q->whereRaw('(sentAt, messageId) < (?, ?)', [$batas->getRawOriginal('sentAt'), $batas->messageId]);
        }
        $pesan = $q->with(['sender', 'order.item.product', 'reads'])->latest('sentAt')->latest('messageId')->limit(self::PER_HALAMAN + 1)->get();

        return response()->json([
            'data' => $pesan->take(self::PER_HALAMAN)->reverse()->values()->map(fn ($m) => Bacaan::pesan($m, $r->user())),
            'adaSebelumnya' => $pesan->count() > self::PER_HALAMAN,
        ]);
    }

    public function kirim(Request $r): JsonResponse
    {
        $ruang = $this->ruang($r);
        $pemilik = $ruang['customerId'] ?? null;
        // Batas 10 MB sementara, ukuran lampiran chat belum ditetapkan di dokumen.
        $d = $r->validate(['messageId' => 'required|uuid', 'message' => 'required|string|max:2000', 'orderId' => 'nullable|string', 'attachment' => ['nullable', 'file', 'max:10240', new IsiBerkas('png', 'jpg')]]);
        $orderId = $d['orderId'] ?? null;
        abort_if($orderId && ! Order::where('customerId', $pemilik)->whereKey($orderId)->exists(), 404, 'Pesanan tidak ditemukan.');

        // Unik di database, jadi dua pesan pertama yang bersamaan tetap memakai thread yang sama.
        $thread = ChatThread::createOrFirst($ruang, ['createdAt' => now()]);
        Gate::authorize('kirim', $thread);

        $sama = fn (?ChatMessage $m) => $m && $m->senderId === $r->user()->userId && $m->threadId === $thread->threadId && $m->message === $d['message'] && $m->orderId === $orderId;
        $m = ChatMessage::find($d['messageId']);
        if (! $m) {
            $lampiran = $r->file('attachment');
            $lokasi = $lampiran ? Storage::disk('local')->putFileAs("chat/{$thread->threadId}", $lampiran, Str::random(40).'.'.strtolower($lampiran->getClientOriginalExtension())) : null;
            abort_if($lokasi === false, 500);
            try {
                $m = ChatMessage::create(['messageId' => $d['messageId'], 'threadId' => $thread->threadId, 'senderId' => $r->user()->userId, 'orderId' => $orderId, 'orderOwnerId' => $orderId ? $pemilik : null, 'message' => $d['message'], 'attachmentURL' => $lokasi, 'sentAt' => now()]);
            } catch (UniqueConstraintViolationException) {
                $lokasi && Storage::disk('local')->delete($lokasi);
                $m = ChatMessage::find($d['messageId']);
            }
        }
        abort_unless($sama($m), 409, 'ID pesan sudah dipakai.');

        return response()->json(['data' => Bacaan::pesan($m->load(['sender', 'order.item.product', 'reads']), $r->user())]);
    }

    /** Menandai satu pesan yang benar-benar tampil di layar. */
    public function baca(Request $r): JsonResponse
    {
        $d = $r->validate(['messageId' => 'required|string']);
        $m = ChatMessage::terlihatOleh($r->user())->whereRelation('thread', $this->ruang($r))->where('senderId', '<>', $r->user()->userId)->findOrFail($d['messageId']);
        DB::table('chat_reads')->insertOrIgnore(['messageId' => $m->messageId, 'userId' => $r->user()->userId, 'readAt' => now()]);

        return response()->json(['data' => null]);
    }

    /** Route {order}: chat tugas. Route {customer}: Admin membuka chat Customer. Tanpa keduanya: chat milik Customer yang masuk. */
    private function ruang(Request $r): array
    {
        if ($order = $r->route('order')) {
            return ['assignmentId' => DesignerAssignment::berlaku($r->user())->where('orderId', $order)->firstOrFail()->assignmentId];
        }

        return ['customerId' => ($id = $r->route('customer')) ? User::where('role', 'customer')->findOrFail($id)->userId : $r->user()->userId];
    }
}
