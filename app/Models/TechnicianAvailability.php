<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TechnicianAvailability extends Model
{
    protected $table = 'technician_availability';
    protected $guarded = [];
    protected $casts = ['is_available' => 'boolean'];
}
