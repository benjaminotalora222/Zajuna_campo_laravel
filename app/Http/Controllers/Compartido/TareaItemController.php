<?php

namespace App\Http\Controllers\Compartido;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\Tarea;
use App\Models\TareaItem;
use Illuminate\Http\Request;

/**
 * Lista de pendientes (checklist tipo Trello) de una tarea.
 * Cada cambio recalcula el estado de la tarea: por iniciar / en progreso / completada.
 */
class TareaItemController extends Controller
{
    /** Superadmin: cualquier tarea. Operativo: solo las tareas a su cargo. */
    private function autorizar(Tarea $tarea): void
    {
        $user = auth()->user();
        if ($user->role_id === 1) return;
        if ($user->role_id === 2 && $tarea->responsable_id === $user->id) return;
        abort(403, 'No tienes permiso sobre esta tarea.');
    }

    /** Respuesta común: la lista y el estado/avance actualizados de la tarea. */
    private function respuesta(Tarea $tarea, array $extra = [])
    {
        $tarea->refresh()->load('items');
        $total = $tarea->items->count();
        $hechos = $tarea->items->where('completado', true)->count();

        return response()->json([
            'ok'      => true,
            'estado'  => $tarea->estado,
            'items'   => $tarea->items,
            'total'   => $total,
            'hechos'  => $hechos,
            'avance'  => $total ? (int) round($hechos * 100 / $total) : null,
        ] + $extra);
    }

    public function store(Request $request, Tarea $tarea)
    {
        $this->autorizar($tarea);

        // Se pueden pegar varias líneas: cada línea es un pendiente
        $request->validate([
            'texto' => 'required|string|max:5000',
        ], [
            'texto.required' => 'Escribe el pendiente que quieres agregar.',
        ]);
        $lineas = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $request->texto)));
        if (!$lineas) {
            return response()->json(['ok' => false, 'message' => 'Escribe el pendiente que quieres agregar.'], 422);
        }
        if ($tarea->items()->count() + count($lineas) > 50) {
            return response()->json(['ok' => false, 'message' => 'La lista puede tener máximo 50 pendientes.'], 422);
        }
        foreach ($lineas as $l) {
            if (mb_strlen($l) > 255) {
                return response()->json(['ok' => false, 'message' => 'Cada pendiente puede tener máximo 255 caracteres.'], 422);
            }
        }

        $tarea->agregarItems($lineas);
        $tarea->recalcularEstadoDesdeItems();

        return $this->respuesta($tarea);
    }

    public function toggle(Tarea $tarea, TareaItem $item)
    {
        $this->autorizar($tarea);
        abort_unless($item->tarea_id === $tarea->id, 404);

        $antes = $tarea->estado;
        $hecho = !$item->completado;
        $item->update([
            'completado'     => $hecho,
            'completado_at'  => $hecho ? now() : null,
            'completado_por' => $hecho ? auth()->id() : null,
        ]);
        $tarea->recalcularEstadoDesdeItems();

        if ($tarea->estado !== $antes && $tarea->estado === 'completada') {
            LogAuditoria::registrar('Tareas', 'Completada', "Se completaron todos los pendientes de la tarea: {$tarea->nombre}");
        }

        return $this->respuesta($tarea, ['cambio_estado' => $tarea->estado !== $antes]);
    }

    public function destroy(Tarea $tarea, TareaItem $item)
    {
        $this->autorizar($tarea);
        abort_unless($item->tarea_id === $tarea->id, 404);

        $item->delete();
        $tarea->recalcularEstadoDesdeItems();

        return $this->respuesta($tarea);
    }
}
