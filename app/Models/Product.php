<?php

namespace App\Models;

class Product extends Dasar
{
    protected $table = 'products';

    protected $primaryKey = 'productId';

    protected $casts = ['isAvailable' => 'boolean', 'needsCustomQuote' => 'boolean', 'basePrice' => 'integer', 'designFee' => 'integer'];

    public function options()
    {
        return $this->hasMany(ProductOption::class, 'productId')->where('isActive', true)->orderBy('optionId');
    }
}
