<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderAddon extends Model
{
    use HasFactory;

    protected $table = 'order_addon';
    protected $primaryKey = 'id';

    protected $fillable = [
        'sale_id',
        'addon_id',
        'action',
        'order_addon_id',
    ];

    public $timestamps = true;

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function productAddon()  // This is the correct relationship name
    {
        return $this->belongsTo(ProductAddon::class, 'addon_id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class, 'order_addon_id', 'order_addon_id');
    }


    public function addonDetails()
    {
        return $this->belongsTo(ProductAddon::class, 'addon_id', 'id')->with('addonImages');
    }
    

}
