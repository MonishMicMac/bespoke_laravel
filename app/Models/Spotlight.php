<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Spotlight extends Model
{
    use HasFactory;

    protected $table = 'spotlight'; // Ensure table name is correct

    // ✅ Add this property to fix the error
    protected $fillable = [
        'shop_id',
        'shop_name',
        'price',
        'title',
        'background_image',
        'brand_logo',
        'action'
    ];
}