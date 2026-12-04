<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OrganisationSeeder::class,
            AdminUserSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            QuoteSeeder::class,
            OrderSeeder::class,
            MileageLogSeeder::class,
        ]);
    }
}
