<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** php artisan db:seed: the starting places. Make your admin first with php artisan pinoy:admin. */
    public function run(): void
    {
        $this->call(PlacesSeeder::class);
    }
}
