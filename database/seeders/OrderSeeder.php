<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Order;
use Carbon\Carbon;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create some sample active orders
        Order::create([
            'items' => ['Burger', 'Fries', 'Coke'],
            'pickup_time' => Carbon::now()->addMinutes(30),
            'is_vip' => false,
            'status' => 'active',
        ]);

        Order::create([
            'items' => ['Pizza Margherita', 'Garlic Bread'],
            'pickup_time' => Carbon::now()->addMinutes(45),
            'is_vip' => true,
            'status' => 'active',
        ]);

        Order::create([
            'items' => ['Caesar Salad', 'Grilled Chicken'],
            'pickup_time' => Carbon::now()->addHour(),
            'is_vip' => false,
            'status' => 'active',
        ]);

        // Create some completed orders
        Order::create([
            'items' => ['Pasta Carbonara', 'Tiramisu'],
            'pickup_time' => Carbon::now()->subHour(),
            'is_vip' => false,
            'status' => 'completed',
        ]);

        Order::create([
            'items' => ['Steak', 'Mashed Potatoes', 'Wine'],
            'pickup_time' => Carbon::now()->subMinutes(30),
            'is_vip' => true,
            'status' => 'completed',
        ]);

        $this->command->info('Sample orders created successfully!');
    }
}


