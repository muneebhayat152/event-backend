<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'user_id',
        'event_id',
        'seats_booked',
        'status',
        'admin_approved_by',
        'super_admin_approved_by',
    ];

    // ✅ RELATION WITH USER
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ✅ RELATION WITH EVENT
    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}