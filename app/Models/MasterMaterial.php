<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterMaterial extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function productMaterials()
    {
        return $this->hasMany(ProductMaterial::class, 'master_material_id');
    }
}
