<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    protected $guarded = [];
    protected $casts = ['requested_start' => 'datetime', 'requested_end' => 'datetime'];

    public function quotation() { return $this->hasOne(Quotation::class, 'request_id'); }
    public function booking() { return $this->hasOne(Booking::class, 'request_id'); }
}
