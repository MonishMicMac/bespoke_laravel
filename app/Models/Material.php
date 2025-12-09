<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'material_name',
        'material_image_url',
    ];

    /**
     * A material belongs to a product
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
