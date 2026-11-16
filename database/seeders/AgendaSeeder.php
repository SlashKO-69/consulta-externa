<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Horarios de prueba (tabla agenda): 24 horas cubiertas todos los días, desde
 * 22 días atrás hasta 90 días adelante. Médicos con 10 cupos; enfermeros en
 * mañana, tarde y noche; admisión y cajeros en turno diurno.
 * Necesita: EmpleadoSeeder.
 *
 * Uso:  php artisan db:seed --class=AgendaSeeder
 */
class AgendaSeeder extends Seeder
{
    public function run(): void
    {
        // Todo o nada: si algo falla, no queda a medias
        DB::transaction(function () {
            DB::unprepared(<<<'SQL_SEED'

INSERT INTO Agenda (fecha, hora_inicio, hora_fin, cupos, estado, ci_empleado)
SELECT
    (current_date + n.n)      AS fecha,
    p.hora_inicio::time,
    p.hora_fin::time,
    p.cupos,
    'abierta',
    p.ci
FROM (VALUES
    -- ci,        inicio,  fin,     cupos, días de la semana (0=dom, 1=lun ... 6=sáb)

    -- Médicos (con cupos, igual que Josefina: 10 fichas, turnos de 4 h)
    ('9000001', '07:00', '11:00', 10,   ARRAY[1,2,3,4,5]),
    ('9000002', '08:00', '12:00', 10,   ARRAY[1,3,5]),
    ('9000003', '08:00', '12:00', 10,   ARRAY[2,4]),
    ('9000004', '14:00', '18:00', 10,   ARRAY[1,2,3,4,5]),
    ('9000005', '14:00', '18:00', 10,   ARRAY[2,4,6]),
    ('9000006', '14:00', '18:00', 10,   ARRAY[1,3,5]),
    ('9000007', '08:00', '14:00', 10,   ARRAY[6,0]),
    ('9000008', '07:00', '11:00', 10,   ARRAY[2,4]),

    -- Enfermeros (mañana 06-14, tarde 14-22, noche 22-06): dos personas por turno
    -- para que los 7 días queden cubiertos las 24 horas
    ('9000009', '06:00', '14:00', NULL, ARRAY[1,2,3,4]),
    ('9000010', '06:00', '14:00', NULL, ARRAY[5,6,0]),
    ('9000011', '14:00', '22:00', NULL, ARRAY[1,2,3,4]),
    ('9000012', '14:00', '22:00', NULL, ARRAY[5,6,0]),
    ('9000013', '22:00', '06:00', NULL, ARRAY[1,2,3,4]),
    ('9000014', '22:00', '06:00', NULL, ARRAY[5,6,0]),
    ('9000015', '06:00', '14:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000016', '14:00', '22:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000017', '06:00', '14:00', NULL, ARRAY[6,0]),
    ('9000018', '14:00', '22:00', NULL, ARRAY[6,0]),

    -- Admisión
    ('9000019', '07:00', '13:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000020', '13:00', '19:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000021', '07:00', '13:00', NULL, ARRAY[6,0]),
    ('9000022', '13:00', '19:00', NULL, ARRAY[6,0]),

    -- Cajeros
    ('9000023', '08:00', '14:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000024', '14:00', '20:00', NULL, ARRAY[1,2,3,4,5]),
    ('9000025', '08:00', '14:00', NULL, ARRAY[6])
) AS p(ci, hora_inicio, hora_fin, cupos, dias)
CROSS JOIN generate_series(-22, 90) AS n(n)
WHERE EXTRACT(DOW FROM (current_date + n.n))::int = ANY (p.dias)
  AND NOT EXISTS (
      SELECT 1 FROM Agenda a
      WHERE a.ci_empleado = p.ci
        AND a.fecha = (current_date + n.n)
        AND a.hora_inicio = p.hora_inicio::time
  );
SQL_SEED);
        });
    }
}