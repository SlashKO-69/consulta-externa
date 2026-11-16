<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ArancelController extends Controller
{
    public function index()
    {
        $aranceles = DB::table('arancel')
            ->orderByRaw("estado = 'activo' DESC")
            ->orderBy('nombre')
            ->get();

        return view('aranceles.index', compact('aranceles'));
    }

    public function create()
    {
        return view('aranceles.form', ['arancel' => null]);
    }

    public function store(Request $request)
    {
        DB::table('arancel')->insert($this->validar($request) + ['estado' => 'activo']);

        return redirect()->route('aranceles.index')->with('ok', 'Servicio registrado.');
    }

    public function edit($id)
    {
        return view('aranceles.form', ['arancel' => $this->buscar($id)]);
    }

    public function update(Request $request, $id)
    {
        $this->buscar($id);

        DB::table('arancel')->where('id_arancel', $id)->update($this->validar($request, $id));

        return redirect()->route('aranceles.index')->with('ok', 'Servicio actualizado.');
    }

    public function baja($id)
    {
        return $this->cambiarEstado($id, 'inactivo', 'Servicio dado de baja.');
    }

    public function alta($id)
    {
        return $this->cambiarEstado($id, 'activo', 'Servicio dado de alta.');
    }

    private function cambiarEstado($id, string $estado, string $mensaje)
    {
        $this->buscar($id);

        DB::table('arancel')->where('id_arancel', $id)->update(['estado' => $estado]);

        return redirect()->route('aranceles.index')->with('ok', $mensaje);
    }

    private function validar(Request $request, $id = null): array
    {
        $datos = $request->validate([
            'nombre' => [
                'required', 'string', 'max:150',
                Rule::unique('arancel', 'nombre')->ignore($id, 'id_arancel'),
            ],
            'precio' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'nombre.required' => 'Escribe el nombre del servicio.',
            'nombre.unique'   => 'Ya existe un servicio con ese nombre.',
            'precio.required' => 'Indica el precio.',
            'precio.numeric'  => 'El precio debe ser un número.',
            'precio.min'      => 'El precio no puede ser negativo.',
        ]);

        $datos['nombre'] = trim($datos['nombre']);
        $datos['precio'] = round((float) $datos['precio'], 2);

        return $datos;
    }

    private function buscar($id)
    {
        $arancel = DB::table('arancel')->where('id_arancel', $id)->first();

        abort_if(! $arancel, 404);

        return $arancel;
    }
}