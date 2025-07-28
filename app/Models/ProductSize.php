<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSize extends Model
{
    use HasFactory;

    protected $table = 'product_size_details';  

    protected $fillable = [
        'size',
        'product_id',
        'detail_name',
        'details_value',
        'action'
    ];


}

