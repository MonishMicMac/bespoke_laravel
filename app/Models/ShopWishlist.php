<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopWishlist extends Model
{
    use HasFactory;

    protected $table = 'shop_wishlist';  // Specify the table name

    protected $fillable = [
        'user_id',
        'shop_id',
         'action'
    ];
}
