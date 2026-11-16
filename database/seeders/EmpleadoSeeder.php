<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Empleados de prueba (tabla empleado): 8 médicos, 10 enfermeros, 4 de admisión
 * y 3 cajeros. No incluye al administrador (ese lo crea AdminSeeder).
 * Contraseña de todos: admin123
 *
 * Uso:  php artisan db:seed --class=EmpleadoSeeder
 */
class EmpleadoSeeder extends Seeder
{
    private const PASSWORD = '$2y$12$AkodweDBNo0UgkffiWSWT.TJel7Edo5Dv/RW.Ow/nRioUahNJLljS';

    public function run(): void
    {
        $ahora = now();
        $filas = [];

        foreach ($this->empleados() as [$ci, $nombre, $paterno, $materno, $rol, $especialidad, $correo, $telefono]) {
            $filas[] = [
                'ci'           => $ci,
                'nombre'       => $nombre,
                'paterno'      => $paterno,
                'materno'      => $materno,
                'rol'          => $rol,
                'especialidad' => $especialidad,
                'correo'       => $correo,
                'telefono'     => $telefono,
                'password'     => self::PASSWORD,
                'estado'       => 'activo',
                'created_at'   => $ahora,
                'updated_at'   => $ahora,
            ];
        }

        // Los que ya existen se dejan como están
        DB::table('empleado')->insertOrIgnore($filas);

        // Contraseña admin123 también para los que ya existían de una carga anterior
        DB::table('empleado')->where('ci', 'like', '90000%')->update(['password' => self::PASSWORD]);
    }

    /** ci, nombre, paterno, materno, rol, especialidad, correo, teléfono */
    private function empleados(): array
    {
        return [
            ['9000001', 'Carlos', 'Mendoza', 'Rojas', 'medico', 'General', 'carlos.mendoza@prueba.test', '70010001'],
            ['9000002', 'Lucía', 'Vaca', 'Soliz', 'medico', 'Pediatría', 'lucia.vaca@prueba.test', '70010002'],
            ['9000003', 'Rodrigo', 'Suárez', 'Peña', 'medico', 'Ginecología', 'rodrigo.suarez@prueba.test', '70010003'],
            ['9000004', 'Andrea', 'Choque', 'Mamani', 'medico', 'General', 'andrea.choque@prueba.test', '70010004'],
            ['9000005', 'Marcelo', 'Justiniano', 'Roca', 'medico', 'Medicina Interna', 'marcelo.justiniano@prueba.test', '70010005'],
            ['9000006', 'Patricia', 'Ribera', 'Añez', 'medico', 'Odontología', 'patricia.ribera@prueba.test', '70010006'],
            ['9000007', 'Fernando', 'Toledo', 'Cuéllar', 'medico', 'General', 'fernando.toledo@prueba.test', '70010007'],
            ['9000008', 'Daniela', 'Parada', 'Vaca', 'medico', 'Pediatría', 'daniela.parada@prueba.test', '70010008'],
            ['9000009', 'Rosa', 'Gutiérrez', 'Flores', 'enfermero', null, 'rosa.gutierrez@prueba.test', '70010009'],
            ['9000010', 'Miguel', 'Quispe', 'Condori', 'enfermero', null, 'miguel.quispe@prueba.test', '70010010'],
            ['9000011', 'Carla', 'Salvatierra', 'Ortiz', 'enfermero', null, 'carla.salvatierra@prueba.test', '70010011'],
            ['9000012', 'Jhonny', 'Mamani', 'Choque', 'enfermero', null, 'jhonny.mamani@prueba.test', '70010012'],
            ['9000013', 'Elena', 'Montaño', 'Rivero', 'enfermero', null, 'elena.montano@prueba.test', '70010013'],
            ['9000014', 'Wilson', 'Cuéllar', 'Egüez', 'enfermero', null, 'wilson.cuellar@prueba.test', '70010014'],
            ['9000015', 'Sandra', 'Roca', 'Terceros', 'enfermero', null, 'sandra.roca@prueba.test', '70010015'],
            ['9000016', 'Pablo', 'Aguilera', 'Dorado', 'enfermero', null, 'pablo.aguilera@prueba.test', '70010016'],
            ['9000017', 'Verónica', 'Pinto', 'Salas', 'enfermero', null, 'veronica.pinto@prueba.test', '70010017'],
            ['9000018', 'Luis', 'Arteaga', 'Vargas', 'enfermero', null, 'luis.arteaga@prueba.test', '70010018'],
            ['9000019', 'Gabriela', 'Moreno', 'Lima', 'admision', null, 'gabriela.moreno@prueba.test', '70010019'],
            ['9000020', 'Óscar', 'Banegas', 'Méndez', 'admision', null, 'oscar.banegas@prueba.test', '70010020'],
            ['9000021', 'Tatiana', 'Prado', 'Cruz', 'admision', null, 'tatiana.prado@prueba.test', '70010021'],
            ['9000022', 'Hugo', 'Zambrana', 'Lara', 'admision', null, 'hugo.zambrana@prueba.test', '70010022'],
            ['9000023', 'Mónica', 'Rivera', 'Ardaya', 'cajero', null, 'monica.rivera@prueba.test', '70010023'],
            ['9000024', 'Iván', 'Ortuño', 'Seleme', 'cajero', null, 'ivan.ortuno@prueba.test', '70010024'],
            ['9000025', 'Karina', 'Lazcano', 'Pérez', 'cajero', null, 'karina.lazcano@prueba.test', '70010025'],
        ];
    }
}