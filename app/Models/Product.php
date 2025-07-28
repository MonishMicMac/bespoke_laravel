<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'product_id',
        'vendor_id',
        'product_name',
        'main_image',
        'category',        // foreign key for category
        'subcategory',     // foreign key for subcategory
        'actual_price',
        'offer_price',
        'gender',
        'is_customizable',
        'customizable_price',
        'description',
        'action'
    ];

    public $timestamps = true;

    // Define the relationship with ProductImages
    public function images()
    {
        return $this->hasMany(ProductImages::class)->where('action', '0');
    }

    // Define the relationship with ProductAddon
    public function addons()
    {
        return $this->hasMany(ProductAddon::class)->where('action', '0');
    }

    // Define the relationship with Category
    public function category()
    {
        return $this->belongsTo(Category::class, 'category');  // 'category' is the foreign key
    }

    // Define the relationship with Subcategory
    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory');  // 'subcategory' is the foreign key
    }

    // Define the relationship with ProductSizes
    public function productSizes()
    {
        return $this->hasMany(ProductSize::class, 'product_id')->where('action', '0');
    }

    // Define the relationship with Vendor
    public function vendor()
    {
        return $this->belongsTo(VendorLogin::class, 'vendor_id');
    }

    // Define the relationship with ProductInfo
    public function productInfo()
    {
        return $this->hasMany(ProductInfo::class, 'product_id')->where('action', '0');
    }


    public function materials()
    {
        return $this->hasMany(Material::class, 'product_id', 'id');
    }
}
