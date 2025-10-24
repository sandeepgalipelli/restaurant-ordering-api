<?php

namespace App\Console\Commands;

use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CompleteOldOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:complete-old
                            {--minutes=30 : Number of minutes after pickup time to auto-complete}
                            {--dry-run : Show what would be completed without actually completing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically complete orders that have passed their pickup time';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $minutes = $this->option('minutes');
        $dryRun = $this->option('dry-run');
        
        $this->info("Looking for active orders to auto-complete (pickup time + {$minutes} minutes)...");
        
        // Find active orders where pickup_time + minutes has passed
        $cutoffTime = Carbon::now()->subMinutes($minutes);
        
        $ordersToComplete = Order::where('status', 'active')
            ->where('pickup_time', '<=', $cutoffTime)
            ->get();
        
        if ($ordersToComplete->isEmpty()) {
            $this->info('No orders found to auto-complete.');
            return Command::SUCCESS;
        }
        
        $this->info("Found {$ordersToComplete->count()} order(s) to complete:");
        
        $table = [];
        foreach ($ordersToComplete as $order) {
            $table[] = [
                'ID' => $order->id,
                'Items' => implode(', ', $order->items),
                'Pickup Time' => $order->pickup_time->format('Y-m-d H:i:s'),
                'VIP' => $order->is_vip ? 'Yes' : 'No',
                'Age (minutes)' => $order->pickup_time->diffInMinutes(Carbon::now()),
            ];
        }
        
        $this->table(
            ['ID', 'Items', 'Pickup Time', 'VIP', 'Age (minutes)'],
            $table
        );
        
        if ($dryRun) {
            $this->warn('DRY RUN: No orders were actually completed.');
            return Command::SUCCESS;
        }
        
        // Complete each order
        $completedCount = 0;
        foreach ($ordersToComplete as $order) {
            if ($order->markAsCompleted()) {
                $completedCount++;
            }
        }
        
        $this->info("Successfully auto-completed {$completedCount} order(s).");
        $this->info("Kitchen capacity freed: {$completedCount} slot(s).");
        
        return Command::SUCCESS;
    }
}

