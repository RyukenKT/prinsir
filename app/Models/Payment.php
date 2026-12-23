<?php

namespace App\Models;

class Payment extends Dasar
{
    protected $table = 'payments';

    protected $primaryKey = 'paymentId';

    protected $casts = ['amount' => 'integer', 'proofUploadedAt' => 'immutable_datetime', 'verifiedAt' => 'immutable_datetime'];
}
