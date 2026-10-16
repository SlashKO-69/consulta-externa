<?php

namespace App\Http\Controllers;

use App\Models\Ficha;
use App\Services\Reservas;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PortalController extends Controller
{
    // Reglas del portal (se pueden cambiar aquí)
    private const MAX_RESERVAS_ACTIVAS = 2;
    private const HORAS_ANTES_PARA_CANCELAR = 2;

    public function inicio(Request $request)
    {
        $paciente = $request->user('paciente');
        $hoy = today()->toDateString();

        $proximas = Ficha::with('agenda.medico')
            ->where('ci_paciente', $paciente->ci)
            ->where('fecha', '>=', $hoy)
            ->whereIn('estado', ['reservada', 'admitida', 'en_espera'])
            ->orderBy('fecha')->orderBy('hora')
            ->get();

        $historial = Ficha::with('agenda.medico')
            ->where('ci_paciente', $paciente->ci)
            ->where(fn ($q) => $q->where('fecha', '<', $hoy)
                ->orWhereIn('estado', ['atendida', 'cancelada', 'no_asistio']))
            ->orderByDesc('fecha')->orderByDesc('hora')
            ->limit(10)
            ->get();

        return view('paciente.inicio', [
            'paciente'     => $paciente,
            'proximas'     => $proximas,
            'historial'    => $historial,
            'cancelables'  => $proximas->filter(fn ($f) => $this->puedeCancelar($f))->pluck('id_ficha')->all(),
            'activas'      => $this->reservasActivas($paciente->ci),
            'maximo'       => self::MAX_RESERVAS_ACTIVAS,
            'horasCancelar' => self::HORAS_ANTES_PARA_CANCELAR,
        ]);
    }

    public function reservar(Request $request, Reservas $reservas)
    {
        $paciente = $request->user('paciente');
        $especialidad = (string) $request->query('especialidad', '');

        $todas = $reservas->agendasDisponibles();

        $especialidades = $todas
            ->map(fn ($a) => $a->medico->especialidad)
            ->filter()->unique()->sort()->values();

        $agendas = $especialidad !== ''
            ? $todas->filter(fn ($a) => $a->medico->especialidad === $especialidad)->values()
            : $todas;

        return view('paciente.reservar', [
            'agendas'        => $agendas,
            'especialidades' => $especialidades,
            'especialidad'   => $especialidad,
            'activas'        => $this->reservasActivas($paciente->ci),
            'maximo'         => self::MAX_RESERVAS_ACTIVAS,
        ]);
    }

    public function guardar(Request $request, Reservas $reservas)
    {
        $paciente = $request->user('paciente');

        $request->validate([
            'id_agenda' => ['required', 'integer'],
        ], [
            'id_agenda.required' => 'Elige un horario.',
            'id_agenda.integer'  => 'Elige un horario.',
        ]);

        if ($this->reservasActivas($paciente->ci) >= self::MAX_RESERVAS_ACTIVAS) {
            return back()->withInput()->withErrors([
                'id_agenda' => 'Ya tienes ' . self::MAX_RESERVAS_ACTIVAS . ' reservas activas. Cancela una para reservar otra.',
            ]);
        }

        $ficha = $reservas->reservar($paciente->ci, (int) $request->input('id_agenda'), 'web');

        return redirect()->route('paciente.reservas.comprobante', $ficha)
            ->with('ok', '¡Reserva confirmada!');
    }

    public function cancelar(Request $request, Ficha $ficha)
    {
        $this->asegurarPropia($request, $ficha);

        if ($ficha->estado !== 'reservada') {
            return back()->with('error', 'Solo puedes cancelar reservas pendientes.');
        }
        if (!$this->puedeCancelar($ficha)) {
            return back()->with('error', 'Ya no puedes cancelar esta reserva por internet. Comunícate con admisión.');
        }

        $ficha->update(['estado' => 'cancelada']);

        return back()->with('ok', 'Reserva cancelada. El cupo quedó libre.');
    }

    public function comprobante(Request $request, Ficha $ficha)
    {
        $this->asegurarPropia($request, $ficha);
        $ficha->load('paciente', 'agenda.medico');

        return view('paciente.comprobante', compact('ficha'));
    }

    // ---------- auxiliares ----------

    private function asegurarPropia(Request $request, Ficha $ficha): void
    {
        abort_unless($ficha->ci_paciente === $request->user('paciente')->ci, 404);
    }

    private function reservasActivas(string $ci): int
    {
        return Ficha::where('ci_paciente', $ci)
            ->where('estado', 'reservada')
            ->where('fecha', '>=', today()->toDateString())
            ->count();
    }

    private function puedeCancelar(Ficha $ficha): bool
    {
        if ($ficha->estado !== 'reservada') {
            return false;
        }

        $inicio = Carbon::parse($ficha->fecha->toDateString() . ' ' . $ficha->hora);

        return $inicio->subHours(self::HORAS_ANTES_PARA_CANCELAR)->isFuture();
    }
}