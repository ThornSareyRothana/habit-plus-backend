<?php

namespace Database\Seeders;

use App\Models\Administrator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdministratorSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || Administrator::exists()) {
            return;
        }
        $password = Str::random(22);
        $admin = new Administrator(['name' => 'Admin', 'email' => 'admin@habit.test', 'password' => $password]);
        $admin->owner = true;
        $admin->save();
        $this->command->line($admin->email.' '.$password);
    }
}
