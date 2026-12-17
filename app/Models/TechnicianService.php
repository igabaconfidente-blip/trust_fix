<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TechnicianService extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function sector()
    {
        return $this->belongsTo(ServiceSector::class, 'sector_id');
    }
}
