<?php

namespace App\Http\Controllers\Compartido;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\ProyectoResponsable;
use App\Models\Tarea;
use App\Models\TareaResponsable;
use Illuminate\Http\Request;

/**
 * Responsables de una tarea, registrados solo con el nombre.
 */
class TareaResponsableController extends Controller
{
    /** Superadmin: cualquier tarea. Operativo: solo las tareas a su cargo. */
    private function autorizar(Tarea $tarea): void
    {
        $user = auth()->user();
        if ($user->role_id === 1) return;
        if ($user->role_id === 2 && $tarea->responsable_id === $user->id) return;
        abort(403, 'No tienes permiso sobre esta tarea.');
    }

    private function respuesta(Tarea $tarea)
    {
        return response()->json(['ok' => true, 'responsables' => $tarea->responsables()->get()]);
    }

    public function store(Request $request, Tarea $tarea)
    {
        $this->autorizar($tarea);

        $validator = validator($request->all(), ProyectoResponsable::reglas(''), ProyectoResponsable::mensajes(''));
        if ($validator->fails()) {
            return response()->json(['ok' => false, 'message' => $validator->errors()->first()], 422);
        }
        $nombre = ProyectoResponsable::limpiar($validator->validated())['nombre'];
        $repetido = $tarea->responsables()->get()->contains(fn ($r) => mb_strtolower($r->nombre) === mb_strtolower($nombre));
        if ($repetido) {
            return response()->json(['ok' => false, 'message' => "{$nombre} ya es responsable de esta tarea."], 422);
        }

        $tarea->responsables()->create(['nombre' => $nombre]);
        LogAuditoria::registrar('Tareas', 'Responsables', "Se registró a {$nombre} como responsable de la tarea: {$tarea->nombre}");

        return $this->respuesta($tarea);
    }

    public function destroy(Tarea $tarea, TareaResponsable $responsable)
    {
        $this->autorizar($tarea);
        abort_unless($responsable->tarea_id === $tarea->id, 404);

        if ($tarea->responsables()->count() <= 1) {
            return response()->json([
                'ok' => false,
                'message' => 'La tarea debe tener al menos un responsable. Registra otro antes de quitar a ' . $responsable->nombre . '.',
            ], 422);
        }

        $responsable->delete();
        LogAuditoria::registrar('Tareas', 'Responsables', "Se quitó a {$responsable->nombre} como responsable de la tarea: {$tarea->nombre}");

        return $this->respuesta($tarea);
    }
}
