<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserAddress extends Model
{
    use HasFactory;

    protected $table = 'user_addresses';

    protected $fillable = ['user_id', 'name', 'phone', 'pincode', 'state', 'city', 'house_building_name', 'area_colony', 'landmark_nearby', 'type', 'lat', 'long', 'action', 'c_date'];
}
