<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSizeNumber extends Model
{
    protected $table = 'product_size_number';

    protected $fillable = [
        'product_id',
        'size',
        'value'
    ];

     public function product()
    {
        return $this->belongsTo(Product::class);
    }
    
}
