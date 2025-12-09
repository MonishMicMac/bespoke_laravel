<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Measurement extends Model
{
    protected $fillable = ['type', 'name', 'img_path', 'action'];

    public function subcategories()
    {
        return $this->belongsToMany(Subcategory::class);
    }
    
}
?>