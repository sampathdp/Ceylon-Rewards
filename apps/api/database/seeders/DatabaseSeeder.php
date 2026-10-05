<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data (provinces, districts, roles, permissions) runs everywhere.
     * Fictional demo data runs only locally and on staging.
     */
    public function run(): void
    {
        $this->call(ReferenceDataSeeder::class);

        if (app()->environment(['local', 'staging'])) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
