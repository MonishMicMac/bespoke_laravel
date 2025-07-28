<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    // Define the table associated with the model (optional if the table name follows Laravel's naming convention)
    protected $table = 'orders';

    // If you want to specify the primary key and it's not the default 'id'
    protected $primaryKey = 'id';

    // Set the fillable fields (these are the fields that can be mass-assigned)
    protected $fillable = [
        'sale_order_id',
        'price',
        'payable_price',
        'addon_price',
        'total_amount',
        'material_amount',
        'order_id',
        'user_id',
        'address_id',
        'transaction_id',
        'coupen_id',
        'discount_used',
        'discount_amt',
        'order_status'
    ];

    // If you want to handle timestamps manually (or if your table doesn't have them)
    public $timestamps = true; // Set to true if using created_at and updated_at

    // Define relationships if applicable (for example, with the User model)
    public function user_login()
    {
        return $this->belongsTo(UserLogin::class, 'user_id');
    }
    public function saleOrders()
    {
        return $this->hasMany(SaleOrder::class, 'sale_id', 'sale_order_id');
    }

    public function product()
{
    return $this->belongsTo(Product::class, 'product_id', 'id');
}

public function address()
{
    return $this->belongsTo(UserAddress::class, 'address_id', 'id');
}

    
    // Additional relationships can be added as necessary
}
