<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesignerPortfolio extends Model
{
    use HasFactory;

    protected $table = 'designer_portfolio';
    protected $fillable = [
        'designer_id',
        'img_path',
        'title',
        'description',

    ];
}
