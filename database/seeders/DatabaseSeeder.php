<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $path = database_path('schema.sql');
        
        // Ejecuta el SQL crudo
        DB::unprepared(file_get_contents($path));
        
        $this->command->info('¡Schema de PostgreSQL ejecutado con éxito desde el seeder!');

        $this->call([
            AdminSeeder::class,
            DiagnosticoSeeder::class, 
            EmpleadoSeeder::class,
            PacienteSeeder::class,
             ArancelSeeder::class,
            AgendaSeeder::class,
            FichaSeeder::class,
            TriajeSeeder::class,
            ConsultaSeeder::class,
        ]);
    }
}