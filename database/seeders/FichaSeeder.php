<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;


class FichaSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            DB::unprepared(<<<'SQL_SEED'

-- =============================================================================
--   FICHAS DE PRUEBA
-- =============================================================================
WITH pac AS (
    SELECT p.Ci, p.sexo,
           date_part('year', age(current_date, p.fecha_nacimiento))::int AS edad
    FROM Paciente p
    WHERE p.Ci LIKE '80000%'
),
pool AS (
    SELECT 'Pediatría'::text AS esp, Ci, row_number() OVER (ORDER BY Ci) - 1 AS idx, count(*) OVER () AS tam
    FROM pac WHERE edad < 15
    UNION ALL
    SELECT 'Ginecología', Ci, row_number() OVER (ORDER BY Ci) - 1, count(*) OVER ()
    FROM pac WHERE sexo = 'F' AND edad >= 14
    UNION ALL
    SELECT 'Medicina Interna', Ci, row_number() OVER (ORDER BY Ci) - 1, count(*) OVER ()
    FROM pac WHERE edad >= 40
    UNION ALL
    SELECT 'General', Ci, row_number() OVER (ORDER BY Ci) - 1, count(*) OVER ()
    FROM pac
    UNION ALL
    SELECT 'Odontología', Ci, row_number() OVER (ORDER BY Ci) - 1, count(*) OVER ()
    FROM pac
),
ag AS (
    SELECT a.id_agenda, a.fecha, a.hora_inicio, a.hora_fin, a.cupos, e.especialidad,
           a.id_agenda AS rn            -- número fijo de cada horario
    FROM Agenda a
    JOIN Empleado e ON e.Ci = a.ci_empleado
    WHERE e.rol = 'medico'
      AND e.Ci LIKE '90000%'
      AND a.cupos IS NOT NULL
      AND a.estado = 'abierta'
      AND a.fecha BETWEEN current_date - 14 AND current_date + 14
),
cand AS (
    -- Un paciente candidato por cada cupo que se va a usar de cada horario

    SELECT ag.id_agenda, ag.fecha, ag.hora_inicio, ag.hora_fin, ag.cupos, k,
           pool.Ci AS ci_paciente
    FROM ag
    CROSS JOIN LATERAL generate_series(1, (2 + (ag.rn % 6))::int) AS k
    JOIN pool ON pool.esp = ag.especialidad
             AND pool.idx = ((ag.rn * 5 + k) % pool.tam)
),
unico AS (
    -- Un paciente no puede tener dos fichas el mismo día (se queda con la más temprana)

    SELECT DISTINCT ON (ci_paciente, fecha) *
    FROM cand
    ORDER BY ci_paciente, fecha, hora_inicio, id_agenda, k
),
num AS (
    -- Se vuelven a numerar las fichas de cada horario: 1, 2, 3...

    SELECT unico.*,
           (row_number() OVER (PARTITION BY id_agenda ORDER BY k))::int AS numero
    FROM unico
)
INSERT INTO Ficha_Admision (fecha, hora, estado, canal, numero, ci_paciente, id_agenda)
SELECT
    n.fecha,
    -- Cada ficha tiene su turno: el horario se reparte entre los cupos
    -- (07:00-11:00 con 10 cupos = una ficha cada 24 minutos: 07:00, 07:24, 07:48...)
    (n.hora_inicio + (n.numero - 1)
        * floor(extract(epoch FROM (n.hora_fin - n.hora_inicio)) / 60 / n.cupos)::int
        * interval '1 minute')::time,
    CASE
        WHEN n.fecha < current_date THEN
            CASE WHEN n.numero % 5 = 0 THEN 'no_asistio'
                 WHEN n.numero % 7 = 0 THEN 'cancelada'
                 ELSE 'atendida' END
        WHEN n.fecha = current_date THEN
            CASE n.numero WHEN 1 THEN 'atendida'
                          WHEN 2 THEN 'en_espera'
                          WHEN 3 THEN 'admitida'
                          ELSE 'reservada' END
        ELSE
            CASE WHEN n.numero % 7 = 0 THEN 'cancelada' ELSE 'reservada' END
    END,
    CASE WHEN n.numero % 3 = 0 THEN 'web' ELSE 'presencial' END,
    n.numero,
    n.ci_paciente,
    n.id_agenda
FROM num n
ON CONFLICT DO NOTHING;



--Estado de las fichas de hoy según su número (las canceladas no se tocan)
UPDATE Ficha_Admision
SET estado = CASE numero
                 WHEN 1 THEN 'atendida'
                 WHEN 2 THEN 'en_espera'
                 WHEN 3 THEN 'admitida'
                 ELSE 'reservada'
             END
WHERE fecha = current_date
  AND ci_paciente LIKE '80000%'
  AND estado <> 'cancelada';

--  Limpieza de lo que ya no corresponde al estado:
--     una ficha que aún no fue atendida no puede tener consulta, receta ni
--     traslado, y una que no pasó por triaje no puede tener triaje.
WITH hoy AS (
    SELECT id_ficha, estado
    FROM Ficha_Admision
    WHERE fecha = current_date
      AND ci_paciente LIKE '80000%'
),
co AS (
    SELECT c.id_consulta
    FROM Consulta_Medica c
    JOIN hoy ON hoy.id_ficha = c.id_ficha
    WHERE hoy.estado IN ('reservada', 'admitida', 'en_espera')
),
d1 AS (DELETE FROM Receta          WHERE id_consulta IN (SELECT id_consulta FROM co)),
d2 AS (DELETE FROM Traslado        WHERE id_consulta IN (SELECT id_consulta FROM co)),
d3 AS (DELETE FROM Registro_SOAP   WHERE id_consulta IN (SELECT id_consulta FROM co)),
d4 AS (DELETE FROM Consulta_Medica WHERE id_consulta IN (SELECT id_consulta FROM co))
DELETE FROM Triaje
WHERE id_ficha IN (SELECT id_ficha FROM hoy WHERE estado IN ('reservada', 'admitida'));
SQL_SEED);
        });
    }
}