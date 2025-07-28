<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DesignerSpecialities extends Model
{
    use HasFactory;

    protected $table = 'designer_specialities';

    
    protected $fillable = [
        'vendor_id',
        'speciality_name',
        'action'

    ];

    }
