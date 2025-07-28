<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReviewImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_review_id',
        'image_path'
    ];

    // Define the relationship with CustomerReview
    public function customerReview()
    {
        return $this->belongsTo(CustomerReview::class);
    }
}

