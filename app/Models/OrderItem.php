<?php

namespace App\Models;

class OrderItem extends Dasar
{
    protected $table = 'order_items';

    protected $primaryKey = 'orderItemId';

    protected $casts = ['price' => 'float', 'subtotal' => 'integer', 'specs' => 'array'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'productId');
    }
}
