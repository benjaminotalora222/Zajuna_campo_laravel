<?php

namespace App\Http\Controllers\Compartido;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\ProyectoInvestigacion;
use App\Models\ProyectoResponsable;
use Illuminate\Http\Request;

/**
 * Registrar o quitar responsables de un proyecto ya creado (los proyectos no se editan).
 */
class ProyectoResponsableController extends Controller
{
    private function autorizar(ProyectoInvestigacion $proyecto): void
    {
        $user = auth()->user();
        if ($user->role_id === 1) return;
        if ($user->role_id === 2 && $proyecto->responsable_id === $user->id) return;
        abort(403, 'No tienes permiso sobre este proyecto.');
    }

    public function store(Request $request, ProyectoInvestigacion $proyecto)
    {
        $this->autorizar($proyecto);

        $validator = validator($request->all(), ProyectoResponsable::reglas(''), ProyectoResponsable::mensajes(''));
        $validator->after(function ($v) use ($request, $proyecto) {
            $nombre = ProyectoResponsable::limpiar(['nombre' => (string) $request->nombre])['nombre'];
            if ($proyecto->responsables()->where('nombre', $nombre)->exists()) {
                $v->errors()->add('nombre', 'Esa persona ya es responsable de este proyecto.');
            }
        });
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('fases_proyecto', $proyecto->id);
        }

        $r = $proyecto->responsables()->create(ProyectoResponsable::limpiar($validator->validated()));

        LogAuditoria::registrar('Proyectos', 'Responsables', "Se registró a {$r->nombre} como responsable del proyecto: {$proyecto->nombre}");
        return back()->with('success', "{$r->nombre} quedó registrado como responsable.")->with('fases_proyecto', $proyecto->id);
    }

    public function destroy(ProyectoInvestigacion $proyecto, ProyectoResponsable $responsable)
    {
        $this->autorizar($proyecto);
        abort_unless($responsable->proyecto_id === $proyecto->id, 404);

        $responsable->delete();

        LogAuditoria::registrar('Proyectos', 'Responsables', "Se quitó a {$responsable->nombre} como responsable del proyecto: {$proyecto->nombre}");
        return back()->with('success', "{$responsable->nombre} ya no es responsable del proyecto.")->with('fases_proyecto', $proyecto->id);
    }
}
