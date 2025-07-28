<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartAddon extends Model
{
    use HasFactory;
    protected $table = "addon_cart";

    protected $fillable = [
        'cart_id',  // The ID of the product in the cart
        'add_on_id',    // Quantity of the product
        'action',      // The action status (e.g., active/inactive)
    ];
    public $timestamps = true;

    public function productAddon()
    {
        return $this->belongsTo(ProductAddon::class, 'add_on_id')->where('action', '0');
    }
    

}

