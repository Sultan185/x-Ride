<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        \App\Models\Vendor::factory(10)->create();
        \App\Models\Restaurant::factory(100)->create();
        $this->call([
            UserSeeder::class,
        ]);
        $this->call([
            SmsSmartAddonSettingsSeeder::class,
            // AdminSeeder::class,
            FoodSeeder::class,
            OrderSeeder::class,
            OrderDetailSeeder::class,

        ]);
    }
}
