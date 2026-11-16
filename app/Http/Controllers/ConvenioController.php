<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConvenioController extends Controller
{
    public function index()
    {
        $convenios = DB::table('convenio')
            ->orderByRaw("estado = 'activo' DESC")
            ->orderBy('nombre_ins_seg')
            ->get();

        return view('convenios.index', compact('convenios'));
    }

    public function create()
    {
        return view('convenios.form', ['convenio' => null]);
    }

    public function store(Request $request)
    {
        DB::table('convenio')->insert($this->validar($request) + ['estado' => 'activo']);

        return redirect()->route('convenios.index')->with('ok', 'Seguro registrado.');
    }

    public function edit($id)
    {
        return view('convenios.form', ['convenio' => $this->buscar($id)]);
    }

    public function update(Request $request, $id)
    {
        $this->buscar($id);

        DB::table('convenio')->where('id_convenio', $id)->update($this->validar($request, $id));

        return redirect()->route('convenios.index')->with('ok', 'Seguro actualizado.');
    }

    public function baja($id)
    {
        return $this->cambiarEstado($id, 'inactivo', 'Seguro dado de baja.');
    }

    public function alta($id)
    {
        return $this->cambiarEstado($id, 'activo', 'Seguro dado de alta.');
    }

    private function cambiarEstado($id, string $estado, string $mensaje)
    {
        $this->buscar($id);

        DB::table('convenio')->where('id_convenio', $id)->update(['estado' => $estado]);

        return redirect()->route('convenios.index')->with('ok', $mensaje);
    }

    private function validar(Request $request, $id = null): array
    {
        $datos = $request->validate([
            'nombre_ins_seg' => [
                'required', 'string', 'max:150',
                Rule::unique('convenio', 'nombre_ins_seg')->ignore($id, 'id_convenio'),
            ],
            'porcentaje' => ['required', 'integer', 'between:1,100'],
        ], [
            'nombre_ins_seg.required' => 'Escribe el nombre del seguro.',
            'nombre_ins_seg.unique'   => 'Ya existe un seguro con ese nombre.',
            'porcentaje.required'     => 'Indica el porcentaje que cubre.',
            'porcentaje.integer'      => 'El porcentaje debe ser un número entero.',
            'porcentaje.between'      => 'El porcentaje debe estar entre 1 y 100.',
        ]);

        $datos['nombre_ins_seg'] = trim($datos['nombre_ins_seg']);

        return $datos;
    }

    private function buscar($id)
    {
        $convenio = DB::table('convenio')->where('id_convenio', $id)->first();

        abort_if(! $convenio, 404);

        return $convenio;
    }
}