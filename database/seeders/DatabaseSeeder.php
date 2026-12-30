<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->error('Development seed data is not permitted in this environment.');

            return;
        }

        $this->call(DevelopmentSeeder::class);
    }
}
