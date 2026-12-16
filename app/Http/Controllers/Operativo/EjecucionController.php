<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\ProyectoInvestigacion;
use App\Models\Tarea;
use App\Models\User;
use Illuminate\Http\Request;

class EjecucionController extends Controller
{
    private function soloOperativo()
    {
        if (!in_array(auth()->user()->role_id, [1, 2])) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloOperativo();

        $userId = auth()->user()->role_id === 2 ? auth()->id() : null;

        $query = Tarea::with(['responsable', 'proyecto', 'items', 'responsables']);

        if ($userId) {
            $query->where('responsable_id', $userId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhereHas('proyecto', fn($p) => $p->where('nombre', 'like', "%{$search}%"));
            });
        }

        if ($proyectoId = $request->input('proyecto_id')) {
            $query->where('proyecto_id', $proyectoId);
        }

        if ($prioridad = $request->input('prioridad')) {
            $query->where('prioridad', $prioridad);
        }

        // Filtro rápido por alertas
        if ($alerta = $request->input('alerta')) {
            if ($alerta === 'vencidas') {
                $query->vencidas();
            } elseif ($alerta === 'proximas') {
                $query->proximasVencer(3);
            }
        }

        $tareas = $query->latest()->get();

        $columnas = [
            'por_iniciar' => $tareas->where('estado', 'por_iniciar')->values(),
            'en_progreso' => $tareas->where('estado', 'en_progreso')->values(),
            'completada'  => $tareas->where('estado', 'completada')->values(),
        ];

        $tareasBase = Tarea::when($userId, fn($q) => $q->where('responsable_id', $userId));
        $vencidasCount = Tarea::vencidas()->when($userId, fn($q) => $q->where('responsable_id', $userId))->count();
        $proximasCount = Tarea::proximasVencer(3)->when($userId, fn($q) => $q->where('responsable_id', $userId))->count();

        $stats = [
            'total'          => (clone $tareasBase)->count(),
            'completadas'    => (clone $tareasBase)->where('estado', 'completada')->count(),
            'en_progreso'    => (clone $tareasBase)->where('estado', 'en_progreso')->count(),
            'pendientes'     => (clone $tareasBase)->where('estado', 'por_iniciar')->count(),
            'vencidas'       => $vencidasCount,
            'proximas'       => $proximasCount,
        ];

        // Colecciones para el Centro de Alertas
        $alertasVencidas = Tarea::with(['responsable', 'proyecto'])->vencidas()
            ->when($userId, fn($q) => $q->where('responsable_id', $userId))
            ->orderBy('fecha_entrega')->get();
        $alertasProximas = Tarea::with(['responsable', 'proyecto'])->proximasVencer(3)
            ->when($userId, fn($q) => $q->where('responsable_id', $userId))
            ->orderBy('fecha_entrega')->get();

        $proyectos = ProyectoInvestigacion::when($userId, fn($q) => $q->where('responsable_id', $userId))->orderBy('nombre')->get();
        $usuarios  = $userId ? collect([auth()->user()]) : User::where('activo', true)->orderBy('name')->get();

        // Nombres ya registrados (proyectos y tareas) para sugerirlos al escribir un responsable
        $nombresResponsables = \App\Models\TareaResponsable::nombresSugeridos();

        return view('operativo.ejecucion.index', compact(
            'columnas', 'stats', 'proyectos', 'usuarios', 'alertasVencidas', 'alertasProximas', 'nombresResponsables'
        ));
    }

    public function alertas()
    {
        $this->soloOperativo();

        $userId = auth()->user()->role_id === 2 ? auth()->id() : null;

        $vencidas = Tarea::with(['responsable', 'proyecto'])->vencidas()
            ->when($userId, fn($q) => $q->where('responsable_id', $userId))
            ->orderBy('fecha_entrega')->get();
        $proximas = Tarea::with(['responsable', 'proyecto'])->proximasVencer(3)
            ->when($userId, fn($q) => $q->where('responsable_id', $userId))
            ->orderBy('fecha_entrega')->get();

        return response()->json([
            'success'       => true,
            'vencidas'      => $vencidas,
            'proximas'      => $proximas,
            'total_alertas' => $vencidas->count() + $proximas->count(),
        ]);
    }

    public function notificarPendientes(Request $request)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2) {
            $res = \App\Services\NotificacionPendientesService::notificarUsuario(auth()->user(), false);
            if ($res['ok'] ?? false) {
                return back()->with('success', $res['mensaje']);
            }
            return back()->with('info', $res['mensaje'] ?? 'No se pudo enviar el correo.');
        }

        $destinatarioTipo = $request->input('destinatario', 'todos');

        if ($destinatarioTipo === 'yo') {
            $res = \App\Services\NotificacionPendientesService::notificarUsuario(auth()->user(), true);
            if ($res['ok'] ?? false) {
                return back()->with('success', $res['mensaje']);
            }
            return back()->with('info', $res['mensaje'] ?? 'No se pudo enviar el correo.');
        }

        $res = \App\Services\NotificacionPendientesService::notificarTodos();
        $total = $res['total_enviados'] ?? 0;

        if ($res['desactivado'] ?? false) {
            return back()->with('info', $res['mensaje']);
        }

        if ($total === 0) {
            return back()->with('info', 'No se encontraron tareas ni requerimientos pendientes para notificar.');
        }

        return back()->with('success', "Se enviaron con éxito {$total} correos de notificación sobre tareas y requerimientos pendientes.");
    }

    public function store(Request $request)
    {
        $this->soloOperativo();

        $data = $request->validate([
            'nombre'         => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion'    => 'nullable|string|max:1000',
            'responsable_id' => 'nullable|exists:users,id',
            'fecha_entrega'  => 'nullable|date|after_or_equal:today',
            'estado'         => 'required|in:por_iniciar,en_progreso,completada',
            'prioridad'      => 'required|in:alta,media,baja',
            'proyecto_id'    => Tarea::reglaProyecto(),
            'items'          => 'nullable|array|max:50',
            'items.*'        => 'nullable|string|max:255',
            'responsables'   => 'required|array|min:1|max:20',
            'responsables.*' => ['required', 'string', 'min:3', 'max:150', 'regex:/^\p{L}[\p{L}\s\-\.\']*$/u'],
        ], [
            'nombre.required'              => 'El nombre de la tarea es obligatorio.',
            'nombre.min'                   => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'                 => 'El nombre de la tarea no puede comenzar con números.',
            'fecha_entrega.after_or_equal' => 'La fecha de entrega no puede ser una fecha pasada.',
            'estado.required'              => 'El estado de la tarea es obligatorio.',
            'prioridad.required'           => 'La prioridad es obligatoria.',
            ...Tarea::MENSAJES_PROYECTO,
            'items.max'                    => 'La lista puede tener máximo 50 pendientes.',
            'items.*.max'                  => 'Cada pendiente de la lista puede tener máximo 255 caracteres.',
            'responsables.required'        => 'La tarea debe tener al menos un responsable. Escribe su nombre y presiona "+ Registrar".',
            'responsables.min'             => 'La tarea debe tener al menos un responsable. Escribe su nombre y presiona "+ Registrar".',
            'responsables.max'             => 'Puedes registrar máximo 20 responsables por tarea.',
            'responsables.*.required'      => 'Escribe el nombre del responsable.',
            'responsables.*.min'           => 'El nombre del responsable debe tener al menos 3 caracteres.',
            'responsables.*.regex'         => 'El nombre del responsable solo debe contener letras.',
        ]);
        $items = $data['items'] ?? [];
        $responsables = $data['responsables'] ?? [];
        unset($data['items'], $data['responsables']);

        if (auth()->user()->role_id === 2) {
            $data['responsable_id'] = auth()->id();
        }

        $tarea = Tarea::create($data);
        $tarea->agregarItems($items);
        $tarea->agregarResponsables($responsables);
        $tarea->recalcularEstadoDesdeItems();
        LogAuditoria::registrar('Tareas', 'Creación', "Se creó la tarea: {$data['nombre']}");

        return response()->json(['ok' => true, 'tarea' => $tarea->load(['responsable', 'proyecto'])]);
    }

    public function show(Tarea $tarea)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $tarea->responsable_id !== auth()->id()) {
            abort(403, 'No tienes permiso para acceder a esta tarea.');
        }

        return response()->json($tarea->load(['responsable', 'proyecto', 'items', 'responsables']));
    }

    public function update(Request $request, Tarea $tarea)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $tarea->responsable_id !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar esta tarea.');
        }

        $data = $request->validate([
            'nombre'         => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion'    => 'nullable|string|max:1000',
            'responsable_id' => 'nullable|exists:users,id',
            'fecha_entrega'  => 'nullable|date|after_or_equal:today',
            'estado'         => 'required|in:por_iniciar,en_progreso,completada',
            'prioridad'      => 'required|in:alta,media,baja',
            'proyecto_id'    => Tarea::reglaProyecto(),
        ], [
            'nombre.required'              => 'El nombre de la tarea es obligatorio.',
            'nombre.min'                   => 'El nombre debe tener al menos 3 caracteres.',
            'nombre.regex'                 => 'El nombre de la tarea no puede comenzar con números.',
            'fecha_entrega.after_or_equal' => 'La fecha de entrega no puede ser una fecha pasada.',
            'estado.required'              => 'El estado de la tarea es obligatorio.',
            'prioridad.required'           => 'La prioridad es obligatoria.',
            ...Tarea::MENSAJES_PROYECTO,
        ]);

        if (auth()->user()->role_id === 2) {
            $data['responsable_id'] = auth()->id();
        }

        $tarea->update($data);
        $tarea->recalcularEstadoDesdeItems(); // con lista de pendientes, el estado depende de ella

        return response()->json(['ok' => true, 'tarea' => $tarea->load(['responsable', 'proyecto'])]);
    }

    public function moverEstado(Request $request, Tarea $tarea)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $tarea->responsable_id !== auth()->id()) {
            abort(403, 'No tienes permiso para modificar esta tarea.');
        }

        $request->validate(['estado' => 'required|in:por_iniciar,en_progreso,completada']);
        if ($error = $tarea->moverAEstado($request->estado)) {
            return response()->json(['ok' => false, 'message' => $error], 422);
        }
        return response()->json(['ok' => true, 'estado' => $tarea->fresh()->estado]);
    }

    public function destroy(Tarea $tarea)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $tarea->responsable_id !== auth()->id()) {
            abort(403, 'No tienes permiso para eliminar esta tarea.');
        }

        $tarea->delete();
        return response()->json(['ok' => true]);
    }
}
