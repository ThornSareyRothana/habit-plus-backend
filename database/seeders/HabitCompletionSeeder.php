<?php

namespace Database\Seeders;

use App\Models\HabitCompletion;
use Illuminate\Database\Seeder;

class HabitCompletionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        HabitCompletion::factory()->count(3)->create();
    }
}
