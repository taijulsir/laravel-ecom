<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(1000, 90000);

        return [
            'user_id' => User::factory(),
            'number' => 'ORD-'.Str::upper(Str::random(12)),
            'subtotal_cents' => $subtotal,
            'shipping_cents' => 500,
            'total_cents' => $subtotal + 500,
            'shipping_address' => [
                'recipient_name' => fake()->name(),
                'phone' => fake()->numerify('+1##########'),
                'line1' => fake()->streetAddress(),
                'line2' => null,
                'city' => fake()->city(),
                'state' => null,
                'postal_code' => fake()->postcode(),
                'country' => 'US',
            ],
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}
