<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;

class Order extends Dasar
{
    const BELUM_BAYAR = [OrderStatus::WaitingPayment, OrderStatus::PaymentRejected];

    const BISA_KEMBALI = [OrderStatus::Designing, OrderStatus::AdminDesignReview, OrderStatus::WaitingCustomerReview];

    protected $table = 'orders';

    protected $primaryKey = 'orderId';

    protected $casts = ['orderStatus' => OrderStatus::class, 'totalPrice' => 'integer', 'designEta' => 'immutable_datetime', 'createdAt' => 'immutable_datetime', 'updatedAt' => 'immutable_datetime'];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customerId');
    }

    public function item()
    {
        return $this->hasOne(OrderItem::class, 'orderId');
    }

    public function brief()
    {
        return $this->hasOne(DesignBrief::class, 'orderId');
    }

    public function files()
    {
        return $this->hasMany(DesignFile::class, 'orderId')->orderBy('fileId');
    }

    public function quotes()
    {
        return $this->hasMany(PriceQuote::class, 'orderId')->orderBy('quoteId');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'orderId')->orderBy('paymentId');
    }

    /** Penugasan yang berlaku. Pengalihan membatalkan penugasan lama. */
    public function assignment()
    {
        return $this->hasOne(DesignerAssignment::class, 'orderId')->where('assignmentStatus', '<>', 'cancelled');
    }

    public function assignments()
    {
        return $this->hasMany(DesignerAssignment::class, 'orderId');
    }

    public function cancellation()
    {
        return $this->hasOne(Cancellation::class, 'orderId');
    }

    public function refund()
    {
        return $this->hasOne(Refund::class, 'orderId');
    }

    public function deliverables()
    {
        return $this->hasMany(DesignDeliverable::class, 'orderId')->orderBy('versionNumber');
    }

    public function history()
    {
        return $this->hasMany(OrderStatusHistory::class, 'orderId')->orderBy('changedAt')->orderBy('historyId');
    }

    public function scopeTugas(Builder $q, string $designerId): void
    {
        $q->whereHas('assignment', fn ($a) => $a->where('designerId', $designerId));
    }

    /** Giliran Admin, termasuk tugas tanpa Designer, pembayaran lewat tenggat, dan dana yang belum dikembalikan. */
    public function scopeAntreanAdmin(Builder $q, string $kelompok = ''): void
    {
        $status = array_filter(OrderStatus::cases(), fn ($s) => $kelompok ? $s->antreanAdmin() === $kelompok : $s->antreanAdmin());
        $q->where(fn ($q) => $q->whereIn('orderStatus', $status)
            ->when(in_array($kelompok, ['', 'desain']), fn ($q) => $q->orWhere(fn ($q) => $q->where('orderStatus', OrderStatus::Designing)->doesntHave('assignment')))
            ->when(in_array($kelompok, ['', 'pembayaran']), fn ($q) => $q->orWhere(fn ($q) => $q->whereIn('orderStatus', self::BELUM_BAYAR)->whereHas('quotes', fn ($q) => $q->where('paymentDueAt', '<', now())))
                ->orWhere(fn ($q) => $q->where('orderStatus', OrderStatus::Cancelled)->doesntHave('refund')->whereRelation('payments', 'paymentStatus', 'verified')->where(fn ($q) => $q->where('designService', 'self')->orWhereRelation('cancellation', 'previousStatus', '<>', OrderStatus::ReadyForProduction)))));
    }

    /** Dana yang harus dikembalikan bila batal: 100% sebelum Designer mulai, 70% sesudahnya, nol sejak Siap Produksi. Desain sendiri 70% sampai mulai dicetak. */
    public function danaKembali(): int
    {
        $status = $this->cancellation ? OrderStatus::from($this->cancellation->previousStatus) : $this->orderStatus;
        $lunas = $this->payments->firstWhere('paymentStatus', 'verified');
        $mandiri = $this->designService === 'self' && $status === OrderStatus::ReadyForProduction;
        if (! $lunas || ! ($mandiri || in_array($status, self::BISA_KEMBALI, true))) {
            return 0;
        }

        return ! $mandiri && $this->assignments->whereNotNull('startedAt')->isEmpty() ? $lunas->amount : (int) round($lunas->amount * 0.7);
    }

    public function sisaRevisi(): int
    {
        return $this->revisionQuota - $this->deliverables->where('customerReview.reviewAction', 'revision')->count();
    }
}
