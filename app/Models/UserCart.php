<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserCart extends Model
{
    use HasFactory;

    // Specify the table name
    protected $table = "user_cart_items";

    // Specify the fillable fields
    protected $fillable = [
        'product_id',  // The ID of the product in the cart
        'material_id', // The ID of the material 
        'cart_qty',    // Quantity of the product
        'action',      // The action status (e.g., active/inactive)
        'c_date',      // Custom date field (if used)
        'user_id',     // The ID of the user who owns the cart
        'size',        // Product size
    ];

    // Optionally, disable timestamps if the table doesn't include `created_at` and `updated_at`
    public $timestamps = true;

    public function material()
{
    return $this->belongsTo(Material::class, 'material_id');
}

public function product()
{
    return $this->belongsTo(Product::class, 'product_id');
}


// public function cartAddons()
// {
//     return $this->hasMany(CartAddon::class, 'cart_id');
// }


public function cartAddons()
{
    return $this->hasMany(CartAddon::class, 'cart_id')->with('productAddon')->whereHas('productAddon', function ($query) {
        $query->where('action', '0');
    });
}


}
