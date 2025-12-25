<?php

namespace App\Events;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Queue\SerializesModels;

class NewOrderForRestaurantEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * تشغيل الإيفنت على Redis Queue
     */
    public string $connection = 'redis';
    public string $queue = 'default';

    /**
     * بيانات الطلب
     */
    public Order $order;

    public function __construct(Order $order)
    {
        // مهم جدًا: نضمن إن الموديل fresh
        $this->order = $order->fresh();
    }

    /**
     * قناة خاصة بالمطعم
     */
    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel(
            'restaurant-orders.' . $this->order->restaurant_id
        );
    }

    /**
     * اسم الإيفنت اللي هيوصل للعميل
     */
    public function broadcastAs(): string
    {
        return 'order.new';
    }

    /**
     * البيانات المرسلة عبر WebSocket
     */
    public function broadcastWith(): array
    {
        return [
            'order_id'     => $this->order->id,
            'order_amount' => (float) $this->order->order_amount,
            'user_id'      => $this->order->user_id,
            'restaurant_id'=> $this->order->restaurant_id,
            'created_at'   => Carbon::parse($this->order->created_at)
                                    ->toDateTimeString(),
        ];
    }
}
