<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    /**
     * Create a new order
     * POST /orders
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createOrder(Request $request): JsonResponse
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*' => 'required|string',
            'pickup_time' => 'required|date|after:now',
            'VIP' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $isVip = $request->input('VIP', false);

        // Check kitchen capacity
        if (!Order::hasKitchenCapacity($isVip)) {
            $suggestedTime = Order::suggestNextAvailablePickupTime();
            
            return response()->json([
                'message' => 'Kitchen is at full capacity',
                'suggestion' => 'Please try ordering later',
                'next_available_pickup_time' => $suggestedTime
            ], 429);
        }

        // Create the order
        $order = Order::create([
            'items' => $request->input('items'),
            'pickup_time' => $request->input('pickup_time'),
            'is_vip' => $isVip,
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Order created successfully',
            'order' => [
                'id' => $order->id,
                'items' => $order->items,
                'pickup_time' => $order->pickup_time->toIso8601String(),
                'is_vip' => $order->is_vip,
                'status' => $order->status,
                'created_at' => $order->created_at->toIso8601String(),
            ]
        ], 201);
    }

    /**
     * List all active orders
     * GET /orders/active
     *
     * @return JsonResponse
     */
    public function listActiveOrders(): JsonResponse
    {
        $activeOrders = Order::getActiveOrders();

        $ordersData = $activeOrders->map(function ($order) {
            return [
                'id' => $order->id,
                'items' => $order->items,
                'pickup_time' => $order->pickup_time->toIso8601String(),
                'is_vip' => $order->is_vip,
                'status' => $order->status,
                'created_at' => $order->created_at->toIso8601String(),
            ];
        });

        return response()->json([
            'active_orders_count' => $activeOrders->count(),
            'kitchen_capacity' => Order::KITCHEN_CAPACITY,
            'orders' => $ordersData
        ], 200);
    }

    /**
     * Mark an order as completed
     * POST /orders/{id}/complete
     *
     * @param int $id
     * @return JsonResponse
     */
    public function completeOrder($id): JsonResponse
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'message' => 'Order not found'
            ], 404);
        }

        if ($order->status === 'completed') {
            return response()->json([
                'message' => 'Order is already completed',
                'order' => [
                    'id' => $order->id,
                    'status' => $order->status,
                ]
            ], 200);
        }

        $order->markAsCompleted();

        return response()->json([
            'message' => 'Order completed successfully',
            'order' => [
                'id' => $order->id,
                'items' => $order->items,
                'pickup_time' => $order->pickup_time->toIso8601String(),
                'is_vip' => $order->is_vip,
                'status' => $order->status,
                'completed_at' => $order->updated_at->toIso8601String(),
            ]
        ], 200);
    }
}



