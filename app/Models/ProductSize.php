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
        'details_value',
        'action',
        'measurement_id' // Matching your spelling
    ];
    
    // Note: I am matching your spelling
    protected $appends = ['measurment_name'];

    public function measurement()
    {
        // Note: I am matching your spelling
        return $this->belongsTo(Measurement::class, 'measurement_id');
    }

    public function getMeasurmentNameAttribute()
    {
        // This logic is correct.
        return $this->measurement ? $this->measurement->name : null;
    }
}