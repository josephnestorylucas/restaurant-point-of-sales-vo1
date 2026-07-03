<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingSource extends Model
{
    use HasFactory;

    protected $fillable = ['title'];

    public function guestRoomReservations(): HasMany
    {
        return $this->hasMany(GuestRoomReservation::class, 'booking_source_id');
    }
}
