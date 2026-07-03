<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportGuestRoomReservationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tracking' => $this->tracking,
            'guest_room' => new GuestRoomResource($this->guestRoom),
            'total_room_service_charges' => $this->total_room_service_charges,
            'reservation_hours' => $this->reservation_hours,
            'sub_total' => $this->sub_total,
            'charge_per_use' => $this->charge_per_use,
            'reservation_days' => $this->reservation_days,
            'created_at' => $this->updated_at->format(config('app.app_date_format')),
            'updated_at' => $this->updated_at->format(config('app.app_date_format')),
        ];
    }
}
