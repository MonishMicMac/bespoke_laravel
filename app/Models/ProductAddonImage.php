<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductAddonImage extends Model
{
    use HasFactory;

    protected $table = 'product_addon_images';

    protected $fillable = [
        'addon_id',  // Include addon_id here
        'product_id', // Add product_id to the fillable array
        'images',     // Correct field name for storing the image path
        'c_date',
        'created_at',
        'updated_at',
    ];

    public function addon()
    {
        return $this->belongsTo(ProductAddon::class, 'addon_id');
    }
    
}
