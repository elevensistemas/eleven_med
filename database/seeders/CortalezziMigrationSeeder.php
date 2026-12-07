<?php

namespace Database\Seeders;

use Database\Seeders\Cortalezzi\CortalezziAgendaSeeder;
use Database\Seeders\Cortalezzi\CortalezziAssignmentsSeeder;
use Database\Seeders\Cortalezzi\CortalezziCommentsSeeder;
use Database\Seeders\Cortalezzi\CortalezziObrasSocialesSeeder;
use Database\Seeders\Cortalezzi\CortalezziPatientsSeeder;
use Database\Seeders\Cortalezzi\CortalezziStudiesSeeder;
use Database\Seeders\Cortalezzi\CortalezziSurgeriesSeeder;
use Database\Seeders\Cortalezzi\CortalezziUsersSeeder;
use Database\Seeders\Cortalezzi\CortalezziVisitsSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CortalezziMigrationSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Migra todos los datos históricos desde la base MySQL legacy `cortalezzi` hacia ElevenMed.
     *
     * Uso:
     *   php artisan db:seed --class=CortalezziMigrationSeeder
     */
    public function run(): void
    {
        $this->call([
            CortalezziUsersSeeder::class,
            CortalezziObrasSocialesSeeder::class,
            CortalezziPatientsSeeder::class,
            CortalezziVisitsSeeder::class,
            CortalezziSurgeriesSeeder::class,
            CortalezziCommentsSeeder::class,
            CortalezziStudiesSeeder::class,
            CortalezziAgendaSeeder::class,
            CortalezziAssignmentsSeeder::class,
        ]);
    }
}

