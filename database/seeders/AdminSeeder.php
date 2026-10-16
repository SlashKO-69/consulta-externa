<?php

namespace Database\Seeders;

use App\Models\Empleado;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Empleado::updateOrCreate(
            ['ci' => '1234567'],
            [
                'nombre'   => 'Administrador',
                'paterno'  => 'Sistema',
                'rol'      => 'administrador',
                'correo'   => 'admin@centrosalud.com',
                'password' => 'admin123',
                'estado'   => 'activo',
            ]
        );
    }
}