<?php

namespace Tests\Feature;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoCompleteOrdersTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test that old orders are auto-completed
     */
    public function test_old_orders_are_auto_completed()
    {
        // Create an order with pickup time in the past
        $oldOrder = Order::create([
            'items' => ['burger', 'fries'],
            'pickup_time' => Carbon::now()->subMinutes(60), // 60 minutes ago
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Create a recent order that should NOT be auto-completed
        $recentOrder = Order::create([
            'items' => ['pizza'],
            'pickup_time' => Carbon::now()->addMinutes(10), // 10 minutes from now
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Run auto-completion with 30 minute buffer
        $completedCount = Order::autoCompleteOldOrders(30);

        // Assert that 1 order was completed
        $this->assertEquals(1, $completedCount);

        // Refresh the orders from database
        $oldOrder->refresh();
        $recentOrder->refresh();

        // Assert statuses
        $this->assertEquals('completed', $oldOrder->status);
        $this->assertEquals('active', $recentOrder->status);
    }

    /**
     * Test that getOrdersForAutoCompletion returns correct orders
     */
    public function test_get_orders_for_auto_completion()
    {
        // Create orders at different times
        $order1 = Order::create([
            'items' => ['item1'],
            'pickup_time' => Carbon::now()->subMinutes(60), // Should be included
            'is_vip' => false,
            'status' => 'active',
        ]);

        $order2 = Order::create([
            'items' => ['item2'],
            'pickup_time' => Carbon::now()->subMinutes(40), // Should be included
            'is_vip' => true,
            'status' => 'active',
        ]);

        $order3 = Order::create([
            'items' => ['item3'],
            'pickup_time' => Carbon::now()->subMinutes(20), // Should NOT be included (within 30 min buffer)
            'is_vip' => false,
            'status' => 'active',
        ]);

        $order4 = Order::create([
            'items' => ['item4'],
            'pickup_time' => Carbon::now()->subMinutes(50), // Already completed - should NOT be included
            'is_vip' => false,
            'status' => 'completed',
        ]);

        $ordersForCompletion = Order::getOrdersForAutoCompletion(30);

        // Should return 2 orders (order1 and order2)
        $this->assertCount(2, $ordersForCompletion);
        
        // Check that the correct orders are returned
        $orderIds = $ordersForCompletion->pluck('id')->toArray();
        $this->assertContains($order1->id, $orderIds);
        $this->assertContains($order2->id, $orderIds);
        $this->assertNotContains($order3->id, $orderIds);
        $this->assertNotContains($order4->id, $orderIds);
    }

    /**
     * Test the console command for auto-completing orders
     */
    public function test_console_command_completes_old_orders()
    {
        // Create an old order
        $oldOrder = Order::create([
            'items' => ['test item'],
            'pickup_time' => Carbon::now()->subMinutes(45),
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Run the artisan command
        $this->artisan('orders:complete-old', ['--minutes' => 30])
            ->expectsOutput('Successfully auto-completed 1 order(s).')
            ->assertExitCode(0);

        // Verify the order was completed
        $oldOrder->refresh();
        $this->assertEquals('completed', $oldOrder->status);
    }

    /**
     * Test dry-run mode doesn't complete orders
     */
    public function test_dry_run_mode_does_not_complete_orders()
    {
        // Create an old order
        $oldOrder = Order::create([
            'items' => ['test item'],
            'pickup_time' => Carbon::now()->subMinutes(45),
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Run the artisan command in dry-run mode
        $this->artisan('orders:complete-old', ['--minutes' => 30, '--dry-run' => true])
            ->expectsOutput('DRY RUN: No orders were actually completed.')
            ->assertExitCode(0);

        // Verify the order is still active
        $oldOrder->refresh();
        $this->assertEquals('active', $oldOrder->status);
    }

    /**
     * Test auto-completion with custom buffer time
     */
    public function test_auto_complete_with_custom_buffer()
    {
        // Create orders at different times
        $order1 = Order::create([
            'items' => ['item1'],
            'pickup_time' => Carbon::now()->subMinutes(65), // Should be completed with 60 min buffer
            'is_vip' => false,
            'status' => 'active',
        ]);

        $order2 = Order::create([
            'items' => ['item2'],
            'pickup_time' => Carbon::now()->subMinutes(50), // Should NOT be completed with 60 min buffer
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Run auto-completion with 60 minute buffer
        $completedCount = Order::autoCompleteOldOrders(60);

        // Assert that only 1 order was completed
        $this->assertEquals(1, $completedCount);

        $order1->refresh();
        $order2->refresh();

        $this->assertEquals('completed', $order1->status);
        $this->assertEquals('active', $order2->status);
    }

    /**
     * Test that VIP orders are also auto-completed
     */
    public function test_vip_orders_are_auto_completed()
    {
        // Create a VIP order with old pickup time
        $vipOrder = Order::create([
            'items' => ['vip meal'],
            'pickup_time' => Carbon::now()->subMinutes(60),
            'is_vip' => true,
            'status' => 'active',
        ]);

        // Run auto-completion
        $completedCount = Order::autoCompleteOldOrders(30);

        // Assert that the VIP order was completed
        $this->assertEquals(1, $completedCount);

        $vipOrder->refresh();
        $this->assertEquals('completed', $vipOrder->status);
    }

    /**
     * Test kitchen capacity is freed after auto-completion
     */
    public function test_kitchen_capacity_freed_after_auto_completion()
    {
        // Fill up the kitchen with old orders
        for ($i = 0; $i < Order::KITCHEN_CAPACITY; $i++) {
            Order::create([
                'items' => ["item $i"],
                'pickup_time' => Carbon::now()->subMinutes(60),
                'is_vip' => false,
                'status' => 'active',
            ]);
        }

        // Kitchen should be full
        $this->assertFalse(Order::hasKitchenCapacity(false));
        $this->assertEquals(Order::KITCHEN_CAPACITY, Order::getActiveOrdersCount());

        // Run auto-completion
        Order::autoCompleteOldOrders(30);

        // Kitchen should now have capacity
        $this->assertTrue(Order::hasKitchenCapacity(false));
        $this->assertEquals(0, Order::getActiveOrdersCount());
    }
}

