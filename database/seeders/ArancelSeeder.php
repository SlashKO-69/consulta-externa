<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ArancelSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->servicios() as [$nombre, $precio]) {
            if (! DB::table('arancel')->where('nombre', $nombre)->exists()) {
                DB::table('arancel')->insert([
                    'nombre' => $nombre,
                    'precio' => $precio,
                    'estado' => 'activo',
                ]);
            }
        }
    }

    /** nombre, precio en Bs */
    private function servicios(): array
    {
        return [
            // --- Consultas ---
            ['Consulta médica general',               30.00],
            ['Consulta pediátrica',                   40.00],
            ['Consulta ginecológica',                 50.00],
            ['Consulta de medicina interna',          50.00],
            ['Consulta odontológica',                 40.00],
            ['Consulta de nutrición',                 40.00],
            ['Consulta psicológica',                  50.00],
            ['Consulta de control (seguimiento)',     20.00],

            // --- Controles y certificados ---
            ['Control prenatal',                      40.00],
            ['Control de crecimiento y desarrollo (niño sano)', 30.00],
            ['Control de paciente crónico (hipertensión, diabetes)', 30.00],
            ['Examen médico general (chequeo)',       50.00],
            ['Certificado médico',                    30.00],

            // --- Enfermería y procedimientos ---
            ['Control de presión arterial',            5.00],
            ['Curación simple',                       15.00],
            ['Drenaje de absceso',                    70.00],
            ['Retiro de puntos',                      20.00],
            ['Inyectable intramuscular o subcutáneo', 10.00],
            ['Inyectable endovenoso',                 15.00],
            ['Nebulización',                          25.00],
            ['Oxigenoterapia',                        30.00],
            ['Terapia de rehidratación oral supervisada', 15.00],
            ['Hidratación endovenosa ambulatoria',    40.00],
            ['Lavado de oído',                        25.00],
            ['Lavado ocular',                         20.00],

            // --- Vacunación ---
            ['Aplicación de vacuna',                  10.00],
            ['Vacuna antiinfluenza',                  60.00],
            ['Vacuna antivaricela',                  120.00],
            ['Vacuna antitetánica',                   30.00],

            // --- Pruebas rápidas de consultorio ---
            ['Glicemia capilar',                      15.00],
            ['Hemoglobina capilar',                   15.00],
            ['Prueba rápida de embarazo',             25.00],
            ['Tira reactiva de orina',                20.00],
            ['Prueba rápida de dengue',               80.00],
            ['Prueba rápida de malaria',              60.00],
            ['Prueba rápida de Chagas',               60.00],
            ['Prueba rápida de COVID-19',             80.00],

            // --- Odontología ---
            ['Limpieza dental (profilaxis)',          80.00],
            ['Obturación (empaste)',                 100.00],
            ['Extracción dental simple',              70.00],
            ['Aplicación de flúor',                   40.00],
            ['Atención dental de urgencia',           60.00],
        ];
    }
}