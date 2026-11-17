<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PagoController extends Controller
{
    /** Estados de la ficha en los que se puede cobrar (el paciente ya llegó al centro). */
    private const ESTADOS_COBRABLES = ['admitida', 'en_espera', 'atendida'];

    /** Fichas del día con su estado de pago. */
    public function index(Request $request)
    {
        $request->validate([
            'fecha'  => ['nullable', 'date_format:Y-m-d'],
            'estado' => ['nullable', 'in:pendiente,pagado'],
        ]);

        $fecha  = $request->input('fecha', now()->toDateString());
        $buscar = trim((string) $request->input('q', ''));
        $estado = (string) $request->input('estado', '');

        $fichas = DB::table('ficha_admision as f')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->leftJoin('pago as g', 'g.id_ficha', '=', 'f.id_ficha')
            ->where('f.fecha', $fecha)
            ->whereIn('f.estado', self::ESTADOS_COBRABLES)
            ->when($buscar !== '', function ($q) use ($buscar) {
                $q->where(function ($w) use ($buscar) {
                    $w->where('p.ci', 'ilike', "%{$buscar}%")
                        ->orWhere('p.nombre', 'ilike', "%{$buscar}%")
                        ->orWhere('p.paterno', 'ilike', "%{$buscar}%")
                        ->orWhere('p.materno', 'ilike', "%{$buscar}%");
                });
            })
            ->when($estado === 'pendiente', fn ($q) => $q->whereNull('g.id_pago'))
            ->when($estado === 'pagado', fn ($q) => $q->whereNotNull('g.id_pago'))
            ->orderBy('f.hora')
            ->orderBy('f.numero')
            ->select(
                'f.id_ficha', 'f.numero', 'f.hora', 'f.estado',
                'p.ci', 'p.nombre', 'p.paterno', 'p.materno',
                'g.id_pago', 'g.numero_recibo', 'g.montototal'
            )
            ->paginate(25)
            ->withQueryString();

        return view('pagos.index', compact('fichas', 'fecha', 'buscar', 'estado'));
    }

    /** Pantalla de cobro de una ficha. */
    public function create($id)
    {
        $ficha = $this->buscarFicha((int) $id);

        if ($respuesta = $this->revisarFicha($ficha)) {
            return $respuesta;
        }

        $aranceles = DB::table('arancel')->where('estado', 'activo')->orderBy('nombre')->get();
        $convenios = DB::table('convenio')->where('estado', 'activo')->orderBy('nombre_ins_seg')->get();
        $sugeridos = $this->serviciosSugeridos($ficha, $aranceles);

        return view('pagos.cobrar', compact('ficha', 'aranceles', 'convenios', 'sugeridos'));
    }

    /** Registra el cobro: calcula todo en el servidor, no confía en los totales de la pantalla. */
    public function store(Request $request, $id)
    {
        $ficha = $this->buscarFicha((int) $id);

        if ($respuesta = $this->revisarFicha($ficha)) {
            return $respuesta;
        }

        $request->validate([
            'servicios'   => ['required', 'array', 'min:1'],
            'servicios.*' => ['integer'],
            'cantidad'    => ['nullable', 'array'],
            'cantidad.*'  => ['nullable', 'integer', 'min:1', 'max:20'],
            'id_convenio' => ['nullable', 'integer'],
            'metodo_pago' => ['required', 'in:efectivo,qr'],
        ], [
            'servicios.required' => 'Marca al menos un servicio para cobrar.',
            'servicios.min'      => 'Marca al menos un servicio para cobrar.',
            'cantidad.*.min'     => 'La cantidad debe ser al menos 1.',
            'cantidad.*.max'     => 'La cantidad máxima por servicio es 20.',
            'metodo_pago.in'     => 'Elige efectivo o QR.',
        ]);

        $ids = array_map('intval', $request->input('servicios'));

        $aranceles = DB::table('arancel')
            ->whereIn('id_arancel', $ids)
            ->where('estado', 'activo')
            ->get()
            ->keyBy('id_arancel');

        if ($aranceles->count() !== count(array_unique($ids))) {
            return back()->withInput()->withErrors(['servicios' => 'Algún servicio ya no está disponible. Actualiza la pantalla.']);
        }

        $convenio = null;
        if ($request->filled('id_convenio')) {
            $convenio = DB::table('convenio')
                ->where('id_convenio', (int) $request->input('id_convenio'))
                ->where('estado', 'activo')
                ->first();

            if (! $convenio) {
                return back()->withInput()->withErrors(['id_convenio' => 'Ese seguro ya no está disponible.']);
            }
        }

        $porcentaje = $convenio ? (int) $convenio->porcentaje : 0;

        $lineas   = [];
        $subtotal = 0;
        foreach ($ids as $idArancel) {
            $cantidad = max(1, min(20, (int) $request->input("cantidad.$idArancel", 1)));
            $precio   = (float) $aranceles[$idArancel]->precio;
            $linea    = round($precio * $cantidad, 2);

            $lineas[] = [
                'id_arancel'      => $idArancel,
                'cantidad'        => $cantidad,
                'precio_unitario' => $precio,
                'subtotal'        => $linea,
            ];
            $subtotal += $linea;
        }

        $cubre = round($subtotal * $porcentaje / 100, 2);
        $total = round($subtotal - $cubre, 2);
        $metodo = $total <= 0 ? 'seguro' : $request->input('metodo_pago');

        try {
            $idPago = DB::transaction(function () use ($ficha, $convenio, $porcentaje, $total, $metodo, $lineas, $request) {
                $idPago = DB::table('pago')->insertGetId([
                    'fechapago'           => now(),
                    'montototal'          => $total,
                    'metodo_pago'         => $metodo,
                    'porcentaje_aplicado' => $porcentaje,
                    'id_ficha'            => $ficha->id_ficha,
                    'id_convenio'         => $convenio?->id_convenio,
                    'ci_empleado'         => $request->user()->ci,
                ], 'id_pago');

                foreach ($lineas as $linea) {
                    DB::table('pago_detalle')->insert($linea + ['id_pago' => $idPago]);
                }

                return $idPago;
            });
        } catch (QueryException $e) {
            // 23505 = llave única repetida: otro cajero ya cobró esta ficha
            if ($e->getCode() === '23505') {
                return redirect()->route('pagos.index', ['fecha' => $ficha->fecha])
                    ->with('error', 'Esta ficha ya fue cobrada.');
            }
            throw $e;
        }

        return redirect()->route('pagos.recibo', $idPago)->with('ok', 'Cobro registrado.');
    }

    /** Recibo imprimible. */
    public function recibo($id)
    {
        $pago = DB::table('pago as g')
            ->join('ficha_admision as f', 'f.id_ficha', '=', 'g.id_ficha')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->join('empleado as e', 'e.ci', '=', 'g.ci_empleado')
            ->leftJoin('convenio as c', 'c.id_convenio', '=', 'g.id_convenio')
            ->where('g.id_pago', (int) $id)
            ->select(
                'g.*',
                'f.numero as ficha_numero', 'f.fecha as ficha_fecha',
                'p.ci as paciente_ci', 'p.nombre as paciente_nombre',
                'p.paterno as paciente_paterno', 'p.materno as paciente_materno',
                'e.nombre as cajero_nombre', 'e.paterno as cajero_paterno',
                'c.nombre_ins_seg'
            )
            ->first();

        abort_if(! $pago, 404);

        $detalles = DB::table('pago_detalle as d')
            ->join('arancel as a', 'a.id_arancel', '=', 'd.id_arancel')
            ->where('d.id_pago', $pago->id_pago)
            ->orderBy('d.id_detalle')
            ->select('a.nombre', 'd.cantidad', 'd.precio_unitario', 'd.subtotal')
            ->get();

        $subtotal = round((float) $detalles->sum('subtotal'), 2);
        $cubre    = round($subtotal * $pago->porcentaje_aplicado / 100, 2);

        return view('pagos.recibo', compact('pago', 'detalles', 'subtotal', 'cubre'));
    }

    private function buscarFicha(int $id)
    {
        $ficha = DB::table('ficha_admision as f')
            ->join('paciente as p', 'p.ci', '=', 'f.ci_paciente')
            ->where('f.id_ficha', $id)
            ->select('f.*', 'p.nombre', 'p.paterno', 'p.materno')
            ->first();

        abort_if(! $ficha, 404);

        return $ficha;
    }

    /** Devuelve una redirección si la ficha no se puede cobrar o ya fue cobrada; null si todo está bien. */
    private function revisarFicha($ficha)
    {
        if (! in_array($ficha->estado, self::ESTADOS_COBRABLES, true)) {
            return redirect()->route('pagos.index', ['fecha' => $ficha->fecha])
                ->with('error', 'Esta ficha no se puede cobrar porque su estado es "' . $ficha->estado . '".');
        }

        $idPago = DB::table('pago')->where('id_ficha', $ficha->id_ficha)->value('id_pago');

        if ($idPago) {
            return redirect()->route('pagos.recibo', $idPago)->with('ok', 'Esta ficha ya estaba cobrada.');
        }

        return null;
    }

    /**
     * Servicio que se deja marcado al abrir el cobro. Es solo una sugerencia:
     * el cajero puede desmarcarlo. Si no hay coincidencia, devuelve una lista vacía.
     *
     * @return int[]
     */
    private function serviciosSugeridos($ficha, $aranceles): array
    {
        // Si la ficha ya tuvo consulta de control, se sugiere el servicio de seguimiento
        $tipo = DB::table('consulta_medica')->where('id_ficha', $ficha->id_ficha)->value('tipo');

        if ($tipo !== null && Str::ascii(mb_strtolower($tipo)) === 'control') {
            $claves = ['consulta de control'];
        } else {
            // Si no, se usa la especialidad del médico de la agenda de la ficha
            $especialidad = DB::table('agenda as a')
                ->join('empleado as e', 'e.ci', '=', 'a.ci_empleado')
                ->where('a.id_agenda', $ficha->id_agenda)
                ->value('e.especialidad');

            $claves = match (Str::ascii(mb_strtolower((string) $especialidad))) {
                'general'          => ['consulta medica general'],
                'medicina interna' => ['medicina interna'],
                'ginecologia'      => ['ginecolog'],
                'odontologia'      => ['odontolog'],
                'pediatria'        => ['pediatric'],
                default            => [],
            };
        }

        foreach ($claves as $clave) {
            $encontrado = $aranceles->first(
                fn ($a) => str_contains(Str::ascii(mb_strtolower($a->nombre)), $clave)
            );

            if ($encontrado) {
                return [(int) $encontrado->id_arancel];
            }
        }

        return [];
    }
}