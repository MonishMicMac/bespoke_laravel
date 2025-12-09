<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MeasurementReference extends Model
{
    use HasFactory;
    protected $guarded = [];
    
    // Note: I am matching your spelling
    protected $appends = ['measurment_name'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function measurement()
    {
        // ⭐ NOTE: This assumes the foreign key is 'measurement_id'
        // which matches your store() function.
        return $this->belongsTo(Measurement::class, 'measurement_id');
    }

    // Note: I am matching your spelling
    public function getMeasurmentNameAttribute()
    {
        // This logic is correct.
        return $this->measurement ? $this->measurement->name : null;
    }
}