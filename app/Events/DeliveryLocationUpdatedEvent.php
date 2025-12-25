<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

class DeliveryLocationUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $connection = 'redis';
    public $queue = 'default';

    public int $orderId;
    public float $lat;
    public float $lng;

    public function __construct(int $orderId, float $lat, float $lng)
    {
        $this->orderId = $orderId;
        $this->lat = $lat;
        $this->lng = $lng;
    }

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("delivery-location.{$this->orderId}");
    }

    public function broadcastAs()
    {
        return "delivery.location.updated";
    }

    public function broadcastWith()
    {
        return [
            'order_id' => $this->orderId,
            'lat' => $this->lat,
            'lng' => $this->lng,
        ];
    }
}
