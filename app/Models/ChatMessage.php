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

    /** Satu-satunya penyaring baca: Customer thread-nya, Admin semua thread Customer, Designer pesan pesanan tugasnya (D3). */
    public function scopeTerlihatOleh(Builder $q, User $u): void
    {
        $q->whereHas('thread', fn ($t) => $u->role === 'customer' ? $t->where('customerId', $u->userId) : $t->whereNotNull('customerId'));

        if ($u->role === 'designer') {
            $q->whereHas('order', fn ($o) => $o->tugas($u->userId));
        }
    }

    public function scopeBelumDibaca(Builder $q, User $u): void
    {
        $q->where('senderId', '<>', $u->userId)->whereDoesntHave('reads', fn ($r) => $r->where('userId', $u->userId));
    }
}
