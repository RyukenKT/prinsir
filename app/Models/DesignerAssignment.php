<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;

class DesignerAssignment extends Dasar
{
    protected $table = 'designer_assignments';

    protected $primaryKey = 'assignmentId';

    public function designer()
    {
        return $this->belongsTo(User::class, 'designerId');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'orderId');
    }

    public function messages()
    {
        return $this->hasManyThrough(ChatMessage::class, ChatThread::class, 'assignmentId', 'threadId', 'assignmentId', 'threadId');
    }

    /** Tidak termasuk penugasan yang sudah dialihkan. Designer hanya miliknya. */
    public function scopeBerlaku(Builder $q, User $u): void
    {
        $q->where('assignmentStatus', '<>', 'cancelled')->when($u->role !== 'admin', fn ($q) => $q->where('designerId', $u->userId));
    }

    /** Chat tugas bisa dibalas. Trigger ps_sender_guard juga menolak Designer pada tugas yang selesai. */
    public function terbuka(): bool
    {
        return in_array($this->assignmentStatus, ['assigned', 'in_progress']) && $this->order->orderStatus !== OrderStatus::Cancelled;
    }
}
