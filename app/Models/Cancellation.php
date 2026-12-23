<?php

namespace App\Models;

class Cancellation extends Dasar
{
    protected $table = 'cancellations';

    protected $primaryKey = 'orderId';

    protected $casts = ['cancelledAt' => 'immutable_datetime'];
}
