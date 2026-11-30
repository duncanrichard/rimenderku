<?php

namespace Database\Factories;

use App\Models\Schedule;
use App\Models\SchedulePayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchedulePayment>
 */
class SchedulePaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'occurrence_at' => fake()->dateTimeBetween('-1 month', '+1 month'),
            'paid_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
