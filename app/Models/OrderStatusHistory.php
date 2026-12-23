<?php

namespace App\Models;

class OrderStatusHistory extends Dasar
{
    protected $table = 'order_status_history';

    protected $primaryKey = 'historyId';

    protected $casts = ['changedAt' => 'immutable_datetime'];

    public function pelaku()
    {
        return $this->belongsTo(User::class, 'changedBy');
    }
}
