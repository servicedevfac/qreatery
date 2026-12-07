<?php

namespace App\Events;

use App\Models\RestaurantTable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RestaurantTableReleased implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly RestaurantTable $restaurantTable) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('restaurants.'.$this->restaurantTable->restaurant_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'tables.released';
    }

    /** @return array{id: int, is_occupied: bool} */
    public function broadcastWith(): array
    {
        return ['id' => $this->restaurantTable->id, 'is_occupied' => false];
    }
}
