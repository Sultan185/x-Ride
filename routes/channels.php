<?php

use Illuminate\Support\Facades\Broadcast;

 Broadcast::routes();


/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});


/**
 * Order status update channel (Customer)
 */
Broadcast::channel('order-status.{orderId}', function ($user, $orderId) {
    return true; 
});

/**
 * New orders for restaurant
 */
Broadcast::channel('restaurant-orders.{restaurantId}', function ($user, $restaurantId) {
    return true;
});

/**
 * Assign order to delivery man
 */
Broadcast::channel('delivery-assign.{deliveryManId}', function ($user, $deliveryManId) {
    return true;
});

/**
 * Delivery man real-time tracking
 */
Broadcast::channel('delivery-location.{orderId}', function ($user, $orderId) {
    return true;
});
