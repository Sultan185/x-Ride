<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class OrderAssignedToDeliveryEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $connection = 'redis';
    public string $queue = 'default';

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;

        // 🔥 Log 1: الإيفنت اتولد
        Log::info("🚀 Event Fired: OrderAssignedToDeliveryEvent", [
            'order_id' => $order->id,
            'delivery_man_id' => $order->delivery_man_id,
        ]);
    }

    public function broadcastOn(): PrivateChannel
    {
        $channel = "delivery-assign.{$this->order->delivery_man_id}";

        // 🔥 Log 2: القناة اللي هيتبعت عليها الإيفنت
        Log::info("📡 Broadcasting to channel", [
            'channel' => $channel,
            'order_id' => $this->order->id,
        ]);

        return new PrivateChannel($channel);
    }

    public function broadcastAs()
    {
        return "order.assigned";
    }

    public function broadcastWith()
    {
        $data = [
            'order_id'            => $this->order->id,
            'restaurant_id'       => $this->order->restaurant_id,
            'delivery_address_id' => $this->order->delivery_address_id,
        ];

        // 🔥 Log 3: البيانات اللي هتتبعت إلى Reverb / الموبايل
        Log::info("📦 Event Payload", $data);

        return $data;
    }
}
