<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;
use App\Models\Order;

class OrderStatusUpdatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    // 🚀 تشغيل الإيفنت على Redis Queue
    public string $connection = 'redis';
    public string $queue = 'default';

    public Order $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    // 🔐 قناة مخصصة للطلب نفسه
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("order-status.{$this->order->id}");
    }

    // 🏷️ اسم الإيفنت الذي يستمع له التطبيق
    public function broadcastAs()
    {
        return "order.status.updated";
    }

    // 📦 البيانات المرسلة إلى التطبيق
    public function broadcastWith()
    {
        return [
            'order_id'        => $this->order->id,
            'order_status'    => $this->order->order_status,
            'user_id'         => $this->order->user_id,
            'restaurant_id'   => $this->order->restaurant_id,
            'delivery_man_id' => $this->order->delivery_man_id,
            'updated_at'      => $this->order->updated_at,
        ];
    }
}
