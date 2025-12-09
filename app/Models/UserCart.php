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
        'user_id',     // The ID of the user
        'price_id',    // The Master Key: Determines Product, Material, and Size
        'cart_qty',    // Quantity (qty)
        'action',      // Status
        'c_date',      // Custom date
        'vendor_id'
    ];

    public $timestamps = true;

    /**
     * Relationship to the Product Price table.
     * Since we only store price_id, this is the gateway to all other details.
     * Access product via: $cart->priceRelation->product
     * Access material via: $cart->priceRelation->material
     * Access size via: $cart->priceRelation->size
     */
    public function priceRelation()
    {
        return $this->belongsTo(ProductPrice::class, 'price_id');
    }

    /**
     * Relationship to Cart Addons.
     */
    public function cartAddons()
    {
        return $this->hasMany(CartAddon::class, 'cart_id')
            ->with('productAddon')
            ->whereHas('productAddon', function ($query) {
                $query->where('action', '0');
            });
    }

      public function user()
    {
        return $this->belongsTo(UserLogin::class, 'user_id');
    }
    
}