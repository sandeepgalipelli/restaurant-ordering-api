<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Carbon\Carbon;

class OrderFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'items' => [
                $this->faker->randomElement(['burger', 'pizza', 'pasta', 'salad', 'sandwich']),
                $this->faker->randomElement(['fries', 'onion rings', 'coleslaw']),
                $this->faker->randomElement(['coke', 'water', 'juice'])
            ],
            'pickup_time' => Carbon::now()->addMinutes($this->faker->numberBetween(30, 120)),
            'is_vip' => $this->faker->boolean(20), // 20% chance of being VIP
            'status' => 'active',
        ];
    }

    /**
     * Indicate that the order is a VIP order.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function vip()
    {
        return $this->state(function (array $attributes) {
            return [
                'is_vip' => true,
            ];
        });
    }

    /**
     * Indicate that the order is completed.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function completed()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'completed',
            ];
        });
    }

    /**
     * Indicate that the order is active.
     *
     * @return \Illuminate\Database\Eloquent\Factories\Factory
     */
    public function active()
    {
        return $this->state(function (array $attributes) {
            return [
                'status' => 'active',
            ];
        });
    }
}


