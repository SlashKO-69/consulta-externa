<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Triaje de prueba (tabla triaje) para las fichas en espera y atendidas, con
 * un enfermero que está de turno a esa hora. Las fichas admitidas quedan sin
 * triaje para poder probar ese módulo.
 * Necesita: FichaSeeder.
 *
 * Uso:  php artisan db:seed --class=TriajeSeeder
 */
class TriajeSeeder extends Seeder
{
    public function run(): void
    {
        // Todo o nada: si algo falla, no queda a medias
        DB::transaction(function () {
            DB::unprepared(<<<'SQL_SEED'

WITH base AS (
    SELECT fa.id_ficha, fa.fecha, fa.hora AS hora_ficha, p.sexo, e.especialidad,
           date_part('year', age(fa.fecha, p.fecha_nacimiento))::int AS edad,
           (fa.id_ficha * 37) % 100      AS r1,   -- números "al azar" fijos por ficha
           (fa.id_ficha * 53 + 17) % 100 AS r2,
           (fa.id_ficha * 71 + 29) % 100 AS r3
    FROM Ficha_Admision fa
    JOIN Agenda   ag ON ag.id_agenda = fa.id_agenda
    JOIN Empleado e  ON e.Ci = ag.ci_empleado
    JOIN Paciente p  ON p.Ci = fa.ci_paciente
    WHERE fa.estado IN ('en_espera', 'atendida')
      AND fa.ci_paciente LIKE '80000%'
),
motivos AS (
    -- Motivo de la evaluación según la especialidad del médico y la edad del paciente
    SELECT b.*,
           (m.lista)[1 + (b.r2 % cardinality(m.lista))] AS motivo
    FROM base b
    CROSS JOIN LATERAL (
        SELECT CASE b.especialidad
            WHEN 'Pediatría'        THEN ARRAY['Control de niño sano', 'Fiebre', 'Tos y resfrío', 'Dolor de garganta', 'Dolor abdominal', 'Vacunación']
            WHEN 'Ginecología'      THEN ARRAY['Control prenatal', 'Control ginecológico', 'Dolor pélvico', 'Control de embarazo']
            WHEN 'Odontología'      THEN ARRAY['Dolor de muela', 'Control dental', 'Limpieza dental', 'Sangrado de encías']
            WHEN 'Medicina Interna' THEN ARRAY['Control de presión', 'Control de diabetes', 'Dolor de pecho leve', 'Mareos', 'Control general']
            ELSE CASE
                WHEN b.edad < 13 THEN ARRAY['Control de niño sano', 'Fiebre', 'Tos y resfrío', 'Dolor de garganta', 'Dolor abdominal']
                ELSE ARRAY['Control general', 'Dolor de cabeza', 'Dolor de garganta', 'Tos y resfrío', 'Dolor abdominal', 'Fiebre', 'Dolor de espalda']
            END
        END AS lista
    ) m
),
medidas AS (
    -- Talla (cm) y IMC objetivo según edad y sexo: así un niño no pesa lo que un adulto
    SELECT mo.*,
           round((CASE
               WHEN edad < 2  THEN 70 + r1 * 0.2
               WHEN edad < 13 THEN 75 + edad * 6 + (r1 - 50) * 0.12
               WHEN edad < 18 THEN 150 + r1 * 0.25 + (CASE WHEN sexo = 'M' THEN 10 ELSE 0 END)
               WHEN sexo = 'M' THEN 163 + r1 * 0.2
               ELSE 151 + r1 * 0.2
           END)::numeric, 0) AS talla,
           (CASE
               WHEN edad < 13 THEN 14.5 + r2 * 0.04
               WHEN edad < 18 THEN 17.5 + r2 * 0.05
               ELSE 20.5 + r2 * 0.1
           END)::numeric AS imc_obj
    FROM motivos mo
)
INSERT INTO Triaje (fecha, hora, peso, altura, temperatura, presion_arterial,
                    frecuencia_cardiaca, imc, motivo_evaluacion, id_ficha, ci_empleado)
SELECT
    md.fecha,
    ht.hora,
    pe.peso,
    md.talla,
    -- Temperatura: normal, salvo cuando el motivo es fiebre
    round(CASE WHEN md.motivo = 'Fiebre' THEN 38.0 + md.r3 * 0.02 ELSE 36.2 + md.r3 * 0.011 END, 1),
    -- Presión arterial según la edad
    CASE
        WHEN md.edad < 13  THEN (ARRAY['90/60', '95/60', '100/65', '90/55'])[1 + (md.r1 % 4)]
        WHEN md.edad >= 60 THEN (ARRAY['130/80', '140/90', '135/85', '145/90', '125/80'])[1 + (md.r1 % 5)]
        ELSE                    (ARRAY['110/70', '120/80', '115/75', '125/80', '130/85', '100/60'])[1 + (md.r1 % 6)]
    END,
    -- Frecuencia cardíaca según la edad (más alta si hay fiebre)
    (CASE WHEN md.edad < 2 THEN 110 + md.r2 * 0.3
          WHEN md.edad < 13 THEN 78 + md.r2 * 0.3
          ELSE 60 + md.r2 * 0.3 END
     + (CASE WHEN md.motivo = 'Fiebre' THEN 10 ELSE 0 END))::int,
    round(pe.peso / power(md.talla / 100.0, 2), 2),
    md.motivo,
    md.id_ficha,
    en.ci_empleado
FROM medidas md
CROSS JOIN LATERAL (
    -- Hora del triaje: el paciente llega y pasa a triaje entre 3 y 18 minutos después
    -- de la hora de su ficha (con segundos, como una hora real).
    -- Con turnos de 24 minutos o más, los pacientes quedan en el mismo orden que sus fichas.
    SELECT (md.hora_ficha + (3 + (md.r1 % 16)) * interval '1 minute'
                          + (md.r2 % 60) * interval '1 second')::time AS hora
) ht
CROSS JOIN LATERAL (
    SELECT round(md.imc_obj * power(md.talla / 100.0, 2), 2) AS peso
) pe
JOIN LATERAL (
    -- Enfermero activo que está de turno a esa hora (según su agenda).
    -- Cuenta también el turno de noche que empezó ayer y termina hoy.
    SELECT a2.ci_empleado
    FROM Agenda a2
    JOIN Empleado e2 ON e2.Ci = a2.ci_empleado
                    AND e2.rol = 'enfermero'
                    AND e2.estado = 'activo'
    WHERE (a2.fecha = md.fecha
           AND a2.hora_inicio <= ht.hora
           AND (a2.hora_fin > ht.hora OR a2.hora_fin <= a2.hora_inicio))
       OR (a2.fecha = md.fecha - 1
           AND a2.hora_fin <= a2.hora_inicio
           AND a2.hora_fin > ht.hora)
    ORDER BY md5(a2.ci_empleado || md.id_ficha::text)
    LIMIT 1
) en ON true
ON CONFLICT DO NOTHING;
SQL_SEED);
        });
    }
}