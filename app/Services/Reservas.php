<?php

namespace App\Services;

use App\Models\Agenda;
use App\Models\Ficha;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Reservas
{
    public function agendasDisponibles()
    {
        $hoy = today()->toDateString();
        $ahora = now()->format('H:i:s');

        return Agenda::with('medico')
            ->withCount(['fichas as ocupados' => fn ($q) => $q->where('estado', '<>', 'cancelada')])
            ->where('estado', 'abierta')
            ->where('fecha', '<=', today()->addDays(30)->toDateString())
            ->where(function ($q) use ($hoy, $ahora) {
                $q->where('fecha', '>', $hoy)
                  ->orWhere(fn ($h) => $h->where('fecha', $hoy)->where('hora_fin', '>', $ahora));
            })
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get()
            ->filter(fn ($a) => $a->ocupados < $a->cupos)
            ->values();
    }

    public function reservar(string $ci, int $idAgenda, string $canal, bool $admitir = false): Ficha
    {
        return DB::transaction(function () use ($ci, $idAgenda, $canal, $admitir) {
            // Se bloquea la agenda para que dos reservas simultáneas no se lleven el mismo cupo
            $agenda = Agenda::whereKey($idAgenda)->lockForUpdate()->first();

            if (!$agenda) {
                throw $this->error('Ese horario ya no existe.');
            }
            if ($agenda->estado !== 'abierta') {
                throw $this->error('Esa agenda está cerrada.');
            }
            if ($agenda->fecha->lt(today())) {
                throw $this->error('Esa agenda es de una fecha pasada.');
            }
            if ($agenda->fecha->isToday() && substr($agenda->hora_fin, 0, 5) <= now()->format('H:i')) {
                throw $this->error('La atención de esa agenda ya terminó.');
            }

            $ocupados = $agenda->fichas()->where('estado', '<>', 'cancelada')->count();
            if ($ocupados >= $agenda->cupos) {
                throw $this->error('Ya no quedan cupos en ese horario. Elige otro.');
            }

            $yaTiene = $agenda->fichas()
                ->where('ci_paciente', $ci)
                ->where('estado', '<>', 'cancelada')
                ->exists();
            if ($yaTiene) {
                throw $this->error('Ya tienes una ficha en ese horario.');
            }

            $numero = (int) Ficha::where('id_agenda', $agenda->id_agenda)->max('numero') + 1;

            return Ficha::create([
                'fecha'       => $agenda->fecha,
                'hora'        => now()->format('H:i:s'),
                'estado'      => ($admitir && $agenda->fecha->isToday()) ? 'admitida' : 'reservada',
                'canal'       => $canal,
                'ci_paciente' => $ci,
                'id_agenda'   => $agenda->id_agenda,
                'numero'      => $numero,
            ]);
        });
    }

    private function error(string $mensaje): ValidationException
    {
        return ValidationException::withMessages(['id_agenda' => $mensaje]);
    }
}