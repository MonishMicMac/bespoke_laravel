<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductInfo extends Model
{
    use HasFactory;

    protected $table = 'product_info';

    protected $fillable = [
        'product_id',
        'details_name',
        'details_value',
        'action',
        'size',
        'measurment_id'
    ];

}
