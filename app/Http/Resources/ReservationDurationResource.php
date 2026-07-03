<?php

namespace App\Http\Resources;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationDurationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'reserved_at_date' => $this->reserved_at_date,
            'reserved_at_time' => $this->reserved_at_time,
            'reserved_till_date' => $this->reserved_till_date,
            'reserved_till_time' => $this->reserved_till_time,
        ];
    }
}
