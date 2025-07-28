<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleOrder extends Model
{
    use HasFactory;

    // Define the table associated with the model
    protected $table = 'sale_order';

    // If you want to specify the primary key and it's not the default 'id'
    protected $primaryKey = 'id';

    // Set the fillable fields (these are the fields that can be mass-assigned)
    protected $fillable = [
        'sale_id',
        'product_id',
        'vendor_id',
        'size',
        'material_id',
        'material_amount',
        'addon_id',
        'action',
        'order_addon_id',
        'quantity',
        'order_status',
        'cancle remark',
        'amount',
        'addon_amount',
        'commission_percentage',
        'total_amount',
        'seller_id'
    ];

    // If you want to handle timestamps manually (or if your table doesn't have them)
    public $timestamps = true; // Set to true if using created_at and updated_at

    // Optionally, define relationships (e.g., belongsTo, hasMany, etc.)
    // In SaleOrder model
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function addons()
    {
        return $this->hasMany(OrderAddon::class, 'order_addon_id', 'order_addon_id')->with('addonDetails');
    }

    public function addonDetails()
    {
        return $this->belongsTo(ProductAddon::class, 'addon_id', 'id'); // Ensure correct column mapping
    }


    // In SaleOrder model

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id'); // Assuming 'order_id' is the foreign key
    }


    // In SaleOrder model
    public function material()
    {
        return $this->belongsTo(Material::class, 'material_id', 'id'); // Link to the Material model
    }
}
