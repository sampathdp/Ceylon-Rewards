<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Phase 1 has no business data. Reference data (districts, roles) arrives
     * with the modules that own it.
     */
    public function run(): void
    {
        //
    }
}
