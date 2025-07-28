<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerReview extends Model
{
    use HasFactory;


    protected $table = 'customer_reviews';

    // The attributes that are mass assignable
    protected $fillable = [
        'user_id', 
        'product_id', 
        'order_id', 
        'rating', 
        'images', 
        'comments', 
        'review_date'
    ];

  
    protected $casts = [
        'images' => 'array',
        'review_date' => 'datetime',  // Ensure review_date is cast to a datetime
    ];

    public function reviewImages()
    {
        return $this->hasMany(ReviewImage::class);
    }
    
    
}
