<?php

namespace Database\Seeders;

use App\Models\SchedulePayment;
use Illuminate\Database\Seeder;

class SchedulePaymentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SchedulePayment::factory()->count(3)->create();
    }
}
