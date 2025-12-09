<?php

namespace App\Models;

use Laravel\Scout\Searchable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory, Searchable;

    protected $table = 'products';

    // ⭐ FIXED: Added all fields from your store() function
    protected $fillable = [
        'product_id',
        'vendor_id',
        'product_name',
        'main_image',
        'category',
        'subcategory',
        'gender',
        'description',
        'is_customizable',
        'is_alter',
        'alter_charge',
        'action'
    ];
    
    // ⭐ REMOVED: All material-related logic.
    // This logic belongs in the ProductMaterial.php model.

    public $timestamps = true;

    // --- RELATIONSHIPS ---

    public function images()
    {
        return $this->hasMany(ProductImages::class)->where('action', '0');
    }

    public function addons()
    {
        // ⭐ RENAMED: Make sure your Addon model is ProductAddon
        return $this->hasMany(ProductAddon::class)->where('action', '0'); 
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category');
    }

    public function subcategory()
    {
        return $this->belongsTo(Subcategory::class, 'subcategory');
    }

    public function measurementReferences()
    {
        return $this->hasMany(MeasurementReference::class);
    }

    public function productSizes()
    {
        return $this->hasMany(ProductSize::class, 'product_id')->where('action', '0');
    }

    public function vendor()
    {
        return $this->belongsTo(VendorLogin::class, 'vendor_id');
    }

    public function productInfo()
    {
        return $this->hasMany(ProductInfo::class, 'product_id')->where('action', '0');
    }

    public function productMaterials()
    {
        return $this->hasMany(ProductMaterial::class);
    }

    public function prices()
    {
        return $this->hasMany(ProductPrice::class, 'product_id');
    }
    
    // --- SEARCHABLE ---

    public function toSearchableArray()
    {
        return [
            'id'            => $this->id,
            'product_name'  => $this->product_name,
            'description'   => $this->description,
        ];
    }
}