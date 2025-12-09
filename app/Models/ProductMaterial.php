<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductMaterial extends Model
{
    use HasFactory;
    
    protected $guarded = [];

    // ⭐ ADDED: Logic moved from Product.php
    // Note: I am matching your spelling "materail_name"
    protected $appends = ['materail_name'];

    // ⭐ ADDED: This hides the full masterMaterial object from the JSON
    protected $hidden = ['masterMaterial'];

    // Belongs to one product
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Belongs to one master material type
    public function masterMaterial()
    {
        // ⭐ FIXED: Your store() function saves to 'master_material_id'
        return $this->belongsTo(MasterMaterial::class, 'master_material_id');
    }
    
    // This product-material combo has many prices (S, M, L)
    public function prices()
    {
        // This is correct.
        return $this->hasMany(ProductPrice::class, 'material_id');
    }

    // ⭐ ADDED: Accessor moved from Product.php
    public function getMaterailNameAttribute()
    {
        // This gets the name from the 'masterMaterial' relationship
        return $this->masterMaterial ? $this->masterMaterial->material_name : null;
    }
}