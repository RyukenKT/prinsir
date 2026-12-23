<?php

namespace App\Models;

class ProductOption extends Dasar
{
    protected $table = 'product_options';

    protected $primaryKey = 'optionId';

    protected $casts = ['extraPrice' => 'integer', 'isActive' => 'boolean'];
}
