<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'material_id',
        'size',
        'actual_price',
        'discount_price',
        'qty',
        'is_out_stock'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function material()
    {
        // ⭐ FIXED: This must point to ProductMaterial
        // Your store() function links this to the ProductMaterial's ID
        return $this->belongsTo(ProductMaterial::class, 'material_id');
    }
}