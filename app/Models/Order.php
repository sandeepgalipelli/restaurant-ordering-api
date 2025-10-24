<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Order extends Model
{
    use HasFactory;

    /**
     * The maximum number of active orders the kitchen can handle
     */
    const KITCHEN_CAPACITY = 5;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'items',
        'pickup_time',
        'is_vip',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'items' => 'array',
        'pickup_time' => 'datetime',
        'is_vip' => 'boolean',
    ];

    /**
     * Get the count of current active orders
     *
     * @return int
     */
    public static function getActiveOrdersCount()
    {
        return self::where('status', 'active')->count();
    }

    /**
     * Check if the kitchen has capacity for a new order
     *
     * @param bool $isVip
     * @return bool
     */
    public static function hasKitchenCapacity($isVip = false)
    {
        // VIP orders bypass the capacity check
        if ($isVip) {
            return true;
        }

        return self::getActiveOrdersCount() < self::KITCHEN_CAPACITY;
    }

    /**
     * Get all active orders
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getActiveOrders()
    {
        return self::where('status', 'active')
            ->orderBy('is_vip', 'desc') // VIP orders first
            ->orderBy('pickup_time', 'asc')
            ->get();
    }

    /**
     * Mark this order as completed
     *
     * @return bool
     */
    public function markAsCompleted()
    {
        $this->status = 'completed';
        return $this->save();
    }

    /**
     * Check if the order is active
     *
     * @return bool
     */
    public function isActive()
    {
        return $this->status === 'active';
    }

    /**
     * Suggest next available pickup time based on current kitchen load
     * Assumes each order takes approximately 30 minutes to prepare
     *
     * @return string
     */
    public static function suggestNextAvailablePickupTime()
    {
        $activeOrders = self::getActiveOrders();
        
        if ($activeOrders->count() < self::KITCHEN_CAPACITY) {
            // Kitchen has capacity, can pickup in 30 minutes
            return Carbon::now()->addMinutes(30)->toIso8601String();
        }

        // Find the earliest pickup time and add 30 minutes
        $earliestPickupTime = $activeOrders->min('pickup_time');
        
        if ($earliestPickupTime) {
            return Carbon::parse($earliestPickupTime)
                ->addMinutes(30)
                ->toIso8601String();
        }

        // Fallback to 1 hour from now
        return Carbon::now()->addHour()->toIso8601String();
    }

    /**
     * Get orders that are eligible for auto-completion
     * Orders are eligible if their pickup time + buffer minutes has passed
     *
     * @param int $bufferMinutes Minutes after pickup time to auto-complete
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public static function getOrdersForAutoCompletion($bufferMinutes = 30)
    {
        $cutoffTime = Carbon::now()->subMinutes($bufferMinutes);
        
        return self::where('status', 'active')
            ->where('pickup_time', '<=', $cutoffTime)
            ->orderBy('pickup_time', 'asc')
            ->get();
    }

    /**
     * Auto-complete orders that have passed their pickup time
     * Returns the number of orders that were completed
     *
     * @param int $bufferMinutes Minutes after pickup time to auto-complete
     * @return int Number of orders completed
     */
    public static function autoCompleteOldOrders($bufferMinutes = 30)
    {
        $orders = self::getOrdersForAutoCompletion($bufferMinutes);
        $completedCount = 0;

        foreach ($orders as $order) {
            if ($order->markAsCompleted()) {
                $completedCount++;
            }
        }

        return $completedCount;
    }
}



