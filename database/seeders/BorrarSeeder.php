<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Borra SOLO los datos de prueba (pacientes 80000xx y empleados 90000xx con
 * sus fichas, triajes, consultas, pagos y horarios). No toca al administrador,
 * los diagnósticos, ni los seguros y servicios.
 *
 * Uso:  php artisan db:seed --class=BorrarDatosPruebaSeeder
 */
class BorrarSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            DB::unprepared(<<<'SQL_BORRAR'
WITH fi AS (SELECT id_ficha FROM Ficha_Admision WHERE ci_paciente LIKE '80000%'),
     co AS (SELECT id_consulta FROM Consulta_Medica WHERE id_ficha IN (SELECT id_ficha FROM fi)),
     d1 AS (DELETE FROM Receta        WHERE id_consulta IN (SELECT id_consulta FROM co)),
     d2 AS (DELETE FROM Traslado      WHERE id_consulta IN (SELECT id_consulta FROM co)),
     d3 AS (DELETE FROM Registro_SOAP WHERE id_consulta IN (SELECT id_consulta FROM co)),
     d4 AS (DELETE FROM Consulta_Medica WHERE id_consulta IN (SELECT id_consulta FROM co)),
     d5 AS (DELETE FROM Pago          WHERE id_ficha IN (SELECT id_ficha FROM fi)),
     d6 AS (DELETE FROM Triaje        WHERE id_ficha IN (SELECT id_ficha FROM fi))
DELETE FROM Ficha_Admision WHERE id_ficha IN (SELECT id_ficha FROM fi);

DELETE FROM Agenda   WHERE ci_empleado LIKE '90000%';
DELETE FROM Paciente WHERE Ci LIKE '80000%';
DELETE FROM Empleado WHERE Ci LIKE '90000%';
SQL_BORRAR);
        });

        $this->command?->info('Datos de prueba borrados.');
    }
}