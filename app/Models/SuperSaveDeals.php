<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuperSaveDeals extends Model
{
    use HasFactory;

    protected $fillable = [
    'type', 'name', 'product_id', 'title', 'price', 'brand_logo', 'action'
];

}
