<?php

namespace App\Models;

class Refund extends Dasar
{
    protected $table = 'refunds';

    protected $primaryKey = 'refundId';

    protected $casts = ['amount' => 'integer', 'transferredAt' => 'immutable_datetime'];
}
