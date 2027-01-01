<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;

class ChatMessage extends Dasar
{
    protected $table = 'chat_messages';

    protected $primaryKey = 'messageId';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $casts = ['sentAt' => 'immutable_datetime'];

    public function thread()
    {
        return $this->belongsTo(ChatThread::class, 'threadId');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'orderId');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'senderId');
    }

    public function reads()
    {
        return $this->hasMany(ChatRead::class, 'messageId');
    }

    /** Satu-satunya penyaring baca: Customer thread-nya, Admin semua thread, Designer pesan pesanan tugasnya (D3) dan chat internal tugasnya (D11). */
    public function scopeTerlihatOleh(Builder $q, User $u): void
    {
        match ($u->role) {
            'customer' => $q->whereRelation('thread', 'customerId', $u->userId),
            'admin' => $q->where(fn ($q) => $q->whereHas('thread', fn ($t) => $t->whereNotNull('customerId'))->orWhere(fn ($q) => $q->internal($u))),
            'designer' => $q->where(fn ($q) => $q->whereHas('order', fn ($o) => $o->tugas($u->userId))->orWhere(fn ($q) => $q->internal($u))),
        };
    }

    /** Chat Admin–Designer pada penugasan yang berlaku. */
    public function scopeInternal(Builder $q, User $u): void
    {
        $q->whereHas('thread.assignment', fn ($a) => $a->berlaku($u));
    }

    public function scopeBelumDibaca(Builder $q, User $u): void
    {
        $q->where('senderId', '<>', $u->userId)->whereDoesntHave('reads', fn ($r) => $r->where('userId', $u->userId));
    }
}
