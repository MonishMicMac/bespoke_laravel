<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductAddon extends Model
{
    use HasFactory;

    protected $table = 'product_addon';

    protected $fillable = [
        'product_id',
        'name',
        'amount',
        'action',
        'c_date',
    ];

    // Define the relationship with Product
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function addonImages()
{
    return $this->hasMany(ProductAddonImage::class, 'addon_id'); // Assuming you have an `AddonImages` model
}


}
