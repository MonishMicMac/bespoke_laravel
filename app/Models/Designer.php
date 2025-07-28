<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Designer extends Model
{
    use HasFactory;

    protected $table = 'designer';
    protected $fillable = [
        'designer_id',
        'designer_name',
        'designer_image',
        'designer_title',
        'designer_rating',

    ];
}
