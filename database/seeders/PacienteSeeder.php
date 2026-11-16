<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Pacientes de prueba (tabla paciente): 30 adultos y 10 niños.
 * Contraseña de todos (por si entran al portal): admin123
 *
 * Uso:  php artisan db:seed --class=PacienteSeeder
 */
class PacienteSeeder extends Seeder
{
    private const PASSWORD = '$2y$12$AkodweDBNo0UgkffiWSWT.TJel7Edo5Dv/RW.Ow/nRioUahNJLljS';

    public function run(): void
    {
        $ahora = now();
        $filas = [];

        foreach ($this->pacientes() as [$ci, $nombre, $paterno, $materno, $celular, $nacimiento, $sexo, $direccion]) {
            $filas[] = [
                'ci'               => $ci,
                'nombre'           => $nombre,
                'paterno'          => $paterno,
                'materno'          => $materno,
                'celular'          => $celular,
                'fecha_nacimiento' => $nacimiento,
                'sexo'             => $sexo,
                'direccion'        => $direccion,
                'password'         => self::PASSWORD,
                'created_at'       => $ahora,
                'updated_at'       => $ahora,
            ];
        }

        // Los que ya existen se dejan como están
        DB::table('paciente')->insertOrIgnore($filas);

        // Contraseña admin123 también para los que ya existían de una carga anterior
        DB::table('paciente')->where('ci', 'like', '80000%')->update(['password' => self::PASSWORD]);
    }

    /** ci, nombre, paterno, materno, celular, fecha de nacimiento, sexo, dirección */
    private function pacientes(): array
    {
        return [
            ['8000001', 'Juan Carlos', 'Mamani', 'Quispe', '71000001', '1985-03-14', 'M', 'Barrio Los Pinos'],
            ['8000002', 'María Elena', 'Flores', 'Rojas', '71000002', '1990-07-22', 'F', 'Zona Norte, Calle 5'],
            ['8000003', 'José Luis', 'Vargas', 'Pérez', '71000003', '1978-11-02', 'M', 'Av. Cañoto 120'],
            ['8000004', 'Ana', 'Gutiérrez', 'Choque', '71000004', '1995-01-30', 'F', 'Barrio Urkupiña'],
            ['8000005', 'Pedro', 'Condori', 'Camacho', '71000005', '1962-05-09', 'M', 'Calle Warnes 45'],
            ['8000006', 'Sofía', 'Rivero', 'Soliz', '71000006', '2001-09-18', 'F', 'Barrio El Carmen'],
            ['8000007', 'Marco Antonio', 'Peña', 'Arce', '71000007', '1970-12-25', 'M', 'Zona Sur, Calle 3'],
            ['8000008', 'Carmen', 'Justiniano', 'Suárez', '71000008', '1958-04-03', 'F', 'Barrio San José'],
            ['8000009', 'Ramiro', 'Roca', 'Ribera', '71000009', '1983-08-11', 'M', 'Av. Bolívar 310'],
            ['8000010', 'Rosario', 'Montaño', 'Salvatierra', '71000010', '1992-06-27', 'F', 'Barrio Los Álamos'],
            ['8000011', 'Alberto', 'Cuéllar', 'Terceros', '71000011', '1975-02-15', 'M', 'Calle Sucre 88'],
            ['8000012', 'Juana', 'Parada', 'Dorado', '71000012', '1949-10-06', 'F', 'Barrio Villa Fátima'],
            ['8000013', 'Daniel', 'Egüez', 'Ortiz', '71000013', '1999-03-08', 'M', 'Zona Central'],
            ['8000014', 'Lidia', 'Salas', 'Lima', '71000014', '1987-12-01', 'F', 'Barrio Las Palmas'],
            ['8000015', 'Sergio', 'Cruz', 'Lara', '71000015', '1968-07-19', 'M', 'Av. Santos Dumont 250'],
            ['8000016', 'Fabiola', 'Mamani', 'Condori', '71000016', '1993-05-21', 'F', 'Barrio Bolívar'],
            ['8000017', 'Víctor', 'Quispe', 'Flores', '71000017', '1955-09-30', 'M', 'Calle Ballivián 14'],
            ['8000018', 'Brenda', 'Rojas', 'Vargas', '71000018', '2003-01-12', 'F', 'Barrio Santa Rosa'],
            ['8000019', 'Henry', 'Pérez', 'Gutiérrez', '71000019', '1980-04-26', 'M', 'Zona Norte, Calle 9'],
            ['8000020', 'Noemí', 'Choque', 'Camacho', '71000020', '1972-08-17', 'F', 'Barrio Los Pinos'],
            ['8000021', 'Edwin', 'Soliz', 'Rivero', '71000021', '1988-10-10', 'M', 'Av. Cañoto 455'],
            ['8000022', 'Silvia', 'Peña', 'Arce', '71000022', '1965-03-23', 'F', 'Barrio El Carmen'],
            ['8000023', 'Gonzalo', 'Justiniano', 'Roca', '71000023', '1991-06-05', 'M', 'Calle Warnes 120'],
            ['8000024', 'Yesenia', 'Ribera', 'Montaño', '71000024', '1996-11-29', 'F', 'Barrio Urkupiña'],
            ['8000025', 'Rolando', 'Salvatierra', 'Cuéllar', '71000025', '1953-01-17', 'M', 'Zona Sur, Calle 7'],
            ['8000026', 'Paola', 'Terceros', 'Parada', '71000026', '1984-02-28', 'F', 'Barrio San José'],
            ['8000027', 'Álvaro', 'Dorado', 'Egüez', '71000027', '1977-09-12', 'M', 'Av. Bolívar 77'],
            ['8000028', 'Teresa', 'Ortiz', 'Salas', '71000028', '1960-12-08', 'F', 'Barrio Los Álamos'],
            ['8000029', 'Cristian', 'Lima', 'Cruz', '71000029', '2000-07-04', 'M', 'Calle Sucre 230'],
            ['8000030', 'Natalia', 'Lara', 'Mamani', '71000030', '1994-04-14', 'F', 'Barrio Villa Fátima'],
            ['8000031', 'Mateo', 'Mamani', 'Flores', '71000031', '2018-05-12', 'M', 'Barrio Los Pinos'],
            ['8000032', 'Valentina', 'Vargas', 'Gutiérrez', '71000032', '2019-08-30', 'F', 'Zona Norte, Calle 5'],
            ['8000033', 'Santiago', 'Condori', 'Rivero', '71000033', '2016-02-09', 'M', 'Barrio El Carmen'],
            ['8000034', 'Camila', 'Rojas', 'Choque', '71000034', '2020-11-21', 'F', 'Barrio Urkupiña'],
            ['8000035', 'Diego', 'Pérez', 'Soliz', '71000035', '2017-06-18', 'M', 'Av. Cañoto 120'],
            ['8000036', 'Isabella', 'Quispe', 'Peña', '71000036', '2021-03-03', 'F', 'Barrio San José'],
            ['8000037', 'Sebastián', 'Roca', 'Justiniano', '71000037', '2015-09-25', 'M', 'Calle Warnes 45'],
            ['8000038', 'Luciana', 'Montaño', 'Ribera', '71000038', '2022-01-14', 'F', 'Barrio Los Álamos'],
            ['8000039', 'Bruno', 'Cuéllar', 'Salvatierra', '71000039', '2014-12-02', 'M', 'Zona Sur, Calle 3'],
            ['8000040', 'Abril', 'Terceros', 'Dorado', '71000040', '2019-04-27', 'F', 'Barrio Villa Fátima'],
        ];
    }
}