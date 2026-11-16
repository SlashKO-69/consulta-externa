<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Consultas de prueba para las fichas atendidas: la consulta (consulta_medica),
 * su registro SOAP (registro_soap) y, en 2 de cada 3, la receta (receta).
 * Las tres tablas se cargan juntas porque dependen una de otra.
 * Necesita: TriajeSeeder y DiagnosticoSeeder.
 *
 * Uso:  php artisan db:seed --class=ConsultaSeeder
 */
class ConsultaSeeder extends Seeder
{
    public function run(): void
    {
        // Todo o nada: si algo falla, no queda a medias
        DB::transaction(function () {
            DB::unprepared(<<<'SQL_SEED'

WITH base AS (
    SELECT fa.id_ficha, fa.fecha, ag.ci_empleado, t.motivo_evaluacion AS motivo, d.id_diagnostico
    FROM Ficha_Admision fa
    JOIN Agenda   ag ON ag.id_agenda = fa.id_agenda
    JOIN Empleado e  ON e.Ci = ag.ci_empleado AND e.rol = 'medico'
    JOIN Triaje   t  ON t.id_ficha = fa.id_ficha
    JOIN Diagnostico d ON d.cie10 = CASE t.motivo_evaluacion
             WHEN 'Control de niño sano'  THEN 'Z00.0'
             WHEN 'Vacunación'            THEN 'Z00.0'
             WHEN 'Control ginecológico'  THEN 'Z00.0'
             WHEN 'Fiebre'                THEN 'R50.9'
             WHEN 'Tos y resfrío'         THEN 'J00'
             WHEN 'Dolor de garganta'     THEN 'J02.9'
             WHEN 'Dolor abdominal'       THEN 'R10.4'
             WHEN 'Dolor pélvico'         THEN 'R10.4'
             WHEN 'Control prenatal'      THEN 'Z34.9'
             WHEN 'Control de embarazo'   THEN 'Z34.9'
             WHEN 'Dolor de muela'        THEN 'K02.9'
             WHEN 'Control dental'        THEN 'K02.9'
             WHEN 'Limpieza dental'       THEN 'K02.9'
             WHEN 'Sangrado de encías'    THEN 'K02.9'
             WHEN 'Control de presión'    THEN 'I10'
             WHEN 'Dolor de pecho leve'   THEN 'I10'
             WHEN 'Control de diabetes'   THEN 'E11.9'
             WHEN 'Mareos'                THEN 'R42'
             WHEN 'Dolor de cabeza'       THEN 'G44.2'
             WHEN 'Dolor de espalda'      THEN 'M54.5'
             ELSE 'Z00.0'                                   -- Control general
         END
    WHERE fa.estado = 'atendida'
      AND fa.ci_paciente LIKE '80000%'
      AND NOT EXISTS (SELECT 1 FROM Consulta_Medica c WHERE c.id_ficha = fa.id_ficha)
),
nueva AS (
    INSERT INTO Consulta_Medica (fecha, motivo, tipo, id_ficha, ci_empleado)
    SELECT b.fecha, b.motivo,
           CASE WHEN b.id_ficha % 3 = 0 THEN 'Control' ELSE 'Consulta nueva' END,
           b.id_ficha, b.ci_empleado
    FROM base b
    RETURNING id_consulta, id_ficha
),
soap AS (
    INSERT INTO Registro_SOAP (subjetivo, objetivo, plan, id_diagnostico, id_consulta)
    SELECT 'Paciente acude por ' || lower(b.motivo) || '. Refiere molestias de '
               || (2 + b.id_ficha % 5) || ' días de evolución.',
           'Paciente en buen estado general; signos vitales según triaje. Examen físico dirigido sin hallazgos de gravedad.',
           'Tratamiento indicado según el diagnóstico, medidas generales y control si persisten los síntomas.',
           b.id_diagnostico,
           n.id_consulta
    FROM nueva n
    JOIN base b ON b.id_ficha = n.id_ficha
)
INSERT INTO Receta (fecha, detalles, id_consulta)
SELECT b.fecha,
       'Indicaciones: reposo, hidratación abundante y medicación según prescripción médica.',
       n.id_consulta
FROM nueva n
JOIN base b ON b.id_ficha = n.id_ficha
WHERE b.id_ficha % 3 <> 0;
SQL_SEED);
        });
    }
}