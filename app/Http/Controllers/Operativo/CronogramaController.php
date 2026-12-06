<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\Evento;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CronogramaController extends Controller
{
    private function soloOperativo()
    {
        if (!in_array(auth()->user()->role_id, [1, 2])) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloOperativo();

        $anio = (int) $request->input('anio', now()->year);
        $mes  = (int) $request->input('mes',  now()->month);

        if ($mes < 1)  { $mes = 12; $anio--; }
        if ($mes > 12) { $mes = 1;  $anio++; }

        $inicio = \Carbon\Carbon::create($anio, $mes, 1)->startOfMonth();
        $fin    = $inicio->copy()->endOfMonth();

        $filtroTipo = $request->input('tipo', '');

        $query = Evento::whereYear('fecha', $anio)->whereMonth('fecha', $mes);
        if (auth()->user()->role_id === 2) {
            $query->where('creado_por', auth()->id());
        }
        if ($filtroTipo) {
            $query->where('tipo', $filtroTipo);
        }

        $eventos = $query->orderBy('fecha')->orderBy('hora_inicio')->get();
        $eventosPorDia = $eventos->groupBy(fn($e) => $e->fecha->day);

        return view('operativo.cronograma.index', compact(
            'eventos', 'eventosPorDia', 'anio', 'mes', 'inicio', 'fin', 'filtroTipo'
        ));
    }

    public function store(Request $request)
    {
        $this->soloOperativo();

        $data = $request->validate([
            'titulo'      => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion' => 'nullable|string|max:1000',
            'tipo'        => 'required|in:visita_tecnica,capacitacion,reunion,show,transferencia,otro',
            'espacio'     => 'nullable|string|max:255',
            'fecha'       => 'required|date|after_or_equal:today',
            'hora_inicio' => 'nullable|date_format:H:i',
            'hora_fin'    => 'nullable|date_format:H:i|after:hora_inicio',
        ], [
            'titulo.required'      => 'El título del evento es obligatorio.',
            'titulo.min'           => 'El título debe tener al menos 3 caracteres.',
            'titulo.regex'         => 'El título del evento no puede comenzar con números.',
            'fecha.required'       => 'La fecha del evento es obligatoria.',
            'fecha.after_or_equal' => 'No se pueden registrar eventos con fechas pasadas.',
            'hora_fin.after'       => 'La hora de fin debe ser posterior a la hora de inicio.',
            'tipo.required'        => 'Debes seleccionar el tipo de evento.',
            'tipo.in'              => 'El tipo de evento seleccionado no es válido.',
        ]);

        if ($choque = Evento::buscarConflicto($data)) {
            throw ValidationException::withMessages(['hora_inicio' => $choque->mensajeConflicto()]);
        }

        $data['creado_por'] = auth()->id();
        $evento = Evento::create($data);

        // Sincronizar y crear actividad en el módulo de Ejecución de Actividades
        $fechaHora = null;
        if (!empty($data['fecha'])) {
            $hora = !empty($data['hora_inicio']) ? $data['hora_inicio'] . ':00' : '00:00:00';
            $fechaHora = "{$data['fecha']} {$hora}";
        }

        Actividad::create([
            'tema'           => $evento->titulo,
            'descripcion'    => $evento->descripcion,
            'tipo'           => $evento->tipo,
            'espacio_fisico' => $evento->espacio,
            'fecha_hora'     => $fechaHora,
            'fecha_limite'   => $evento->fecha,
            'responsable_id' => $evento->creado_por,
            'estado'         => 'pendiente',
            'progreso'       => 0,
            'evento_id'      => $evento->id,
        ]);

        return response()->json(['ok' => true, 'message' => 'Evento creado y conectado a ejecución de actividades.']);
    }

    public function show(Evento $evento)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $evento->creado_por !== auth()->id()) {
            abort(403, 'No tienes permiso para acceder a este evento.');
        }

        return response()->json($evento);
    }

    public function update(Request $request, Evento $evento)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $evento->creado_por !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar este evento.');
        }

        $data = $request->validate([
            'titulo'      => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion' => 'nullable|string|max:1000',
            'tipo'        => 'required|in:visita_tecnica,capacitacion,reunion,show,transferencia,otro',
            'espacio'     => 'nullable|string|max:255',
            'fecha'       => 'required|date|after_or_equal:today',
            'hora_inicio' => 'nullable|date_format:H:i',
            'hora_fin'    => 'nullable|date_format:H:i|after:hora_inicio',
        ], [
            'titulo.required'      => 'El título del evento es obligatorio.',
            'titulo.min'           => 'El título debe tener al menos 3 caracteres.',
            'titulo.regex'         => 'El título del evento no puede comenzar con números.',
            'fecha.required'       => 'La fecha del evento es obligatoria.',
            'fecha.after_or_equal' => 'No se pueden registrar eventos con fechas pasadas.',
            'hora_fin.after'       => 'La hora de fin debe ser posterior a la hora de inicio.',
            'tipo.required'        => 'Debes seleccionar el tipo de evento.',
            'tipo.in'              => 'El tipo de evento seleccionado no es válido.',
        ]);

        if ($choque = Evento::buscarConflicto($data, $evento->id)) {
            throw ValidationException::withMessages(['hora_inicio' => $choque->mensajeConflicto()]);
        }

        $evento->update($data);

        // Actualizar actividad vinculada
        $fechaHora = null;
        if (!empty($data['fecha'])) {
            $hora = !empty($data['hora_inicio']) ? $data['hora_inicio'] . ':00' : '00:00:00';
            $fechaHora = "{$data['fecha']} {$hora}";
        }

        Actividad::updateOrCreate(
            ['evento_id' => $evento->id],
            [
                'tema'           => $evento->titulo,
                'descripcion'    => $evento->descripcion,
                'tipo'           => $evento->tipo,
                'espacio_fisico' => $evento->espacio,
                'fecha_hora'     => $fechaHora,
                'fecha_limite'   => $evento->fecha,
                'responsable_id' => $evento->creado_por ?? auth()->id(),
            ]
        );

        return response()->json(['ok' => true, 'message' => 'Evento actualizado.']);
    }

    public function destroy(Evento $evento)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $evento->creado_por !== auth()->id()) {
            abort(403, 'No tienes permiso para eliminar este evento.');
        }

        Actividad::where('evento_id', $evento->id)->delete();
        $evento->delete();
        return response()->json(['ok' => true, 'message' => 'Evento eliminado.']);
    }
}
