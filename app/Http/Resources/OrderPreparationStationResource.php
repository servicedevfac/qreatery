<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderPreparationStationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'station' => $this->station->value,
            'status' => $this->status,
            'accepted_at' => $this->accepted_at,
            'started_at' => $this->started_at,
            'ready_at' => $this->ready_at,
        ];
    }
}
