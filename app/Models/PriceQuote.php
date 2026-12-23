<?php

namespace App\Models;

class PriceQuote extends Dasar
{
    protected $table = 'price_quotes';

    protected $primaryKey = 'quoteId';

    protected $casts = ['printCost' => 'integer', 'designCost' => 'integer', 'optionCost' => 'integer', 'total' => 'integer', 'decidedAt' => 'immutable_datetime', 'paymentDueAt' => 'immutable_datetime'];
}
