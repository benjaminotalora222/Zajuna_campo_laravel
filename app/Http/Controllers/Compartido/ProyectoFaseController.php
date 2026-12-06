<?php

namespace App\Http\Controllers\Compartido;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\ProyectoFase;
use App\Models\ProyectoInvestigacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Fases de los proyectos de investigación (superadmin y operativo).
 * Las fases no se editan: se agregan, se inician, se completan o (si están pendientes) se quitan.
 */
class ProyectoFaseController extends Controller
{
    /** Superadmin: cualquier proyecto. Operativo: solo los proyectos de los que es responsable. */
    private function autorizar(ProyectoInvestigacion $proyecto): void
    {
        $user = auth()->user();
        if ($user->role_id === 1) return;
        if ($user->role_id === 2 && $proyecto->responsable_id === $user->id) return;
        abort(403, 'No tienes permiso sobre este proyecto.');
    }

    private function volver(ProyectoInvestigacion $proyecto, string $mensaje)
    {
        return back()->with('success', $mensaje)->with('fases_proyecto', $proyecto->id);
    }

    private function error(ProyectoInvestigacion $proyecto, string $mensaje)
    {
        return back()->withErrors(['fases' => $mensaje])->with('fases_proyecto', $proyecto->id);
    }

    public function store(Request $request, ProyectoInvestigacion $proyecto)
    {
        $this->autorizar($proyecto);

        $validator = validator($request->all(), [
            'nombre'         => ['required', 'string', 'min:3', 'max:150', 'regex:/^\p{L}/u'],
            'que_toca'       => 'nullable|string|max:1000',
            'proyecto_responsable_id' => [
                'nullable',
                Rule::exists('proyecto_responsables', 'id')->where('proyecto_id', $proyecto->id),
            ],
            'fecha_limite'   => 'nullable|date',
        ], [
            'nombre.required' => 'Escribe el nombre de la fase.',
            'nombre.min'      => 'El nombre de la fase debe tener al menos 3 caracteres.',
            'nombre.regex'    => 'El nombre de la fase debe comenzar con una letra.',
            'que_toca.max'    => 'La descripción de lo que toca no puede superar 1000 caracteres.',
            'fecha_limite.date' => 'La fecha límite no es válida.',
            'proyecto_responsable_id.exists' => 'El responsable elegido no está registrado en este proyecto.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('fases_proyecto', $proyecto->id);
        }

        $data = $validator->validated();
        $data['orden'] = (int) $proyecto->fases()->max('orden') + 1;
        $proyecto->fases()->create($data);
        $proyecto->recalcularDesdeFases();

        LogAuditoria::registrar('Proyectos', 'Fases', "Se agregó la fase \"{$data['nombre']}\" al proyecto: {$proyecto->nombre}");
        return $this->volver($proyecto, "Fase \"{$data['nombre']}\" agregada.");
    }

    public function iniciar(ProyectoInvestigacion $proyecto, ProyectoFase $fase)
    {
        $this->autorizar($proyecto);
        abort_unless($fase->proyecto_id === $proyecto->id, 404);

        if ($fase->estado !== 'pendiente') {
            return $this->error($proyecto, 'Esta fase ya fue iniciada.');
        }
        if ($proyecto->fases()->where('estado', 'en_curso')->exists()) {
            return $this->error($proyecto, 'Ya hay una fase en curso. Complétala antes de iniciar otra.');
        }
        if ($proyecto->fases()->where('orden', '<', $fase->orden)->where('estado', '!=', 'completada')->exists()) {
            return $this->error($proyecto, 'Primero hay que completar las fases anteriores.');
        }

        $fase->update(['estado' => 'en_curso', 'iniciada_at' => now()]);
        $proyecto->recalcularDesdeFases();

        LogAuditoria::registrar('Proyectos', 'Fases', "Se inició la fase \"{$fase->nombre}\" del proyecto: {$proyecto->nombre}");
        return $this->volver($proyecto, "Fase \"{$fase->nombre}\" iniciada.");
    }

    public function completar(ProyectoInvestigacion $proyecto, ProyectoFase $fase)
    {
        $this->autorizar($proyecto);
        abort_unless($fase->proyecto_id === $proyecto->id, 404);

        if ($fase->estado !== 'en_curso') {
            return $this->error($proyecto, 'Solo se puede completar la fase que está en curso.');
        }

        $siguiente = DB::transaction(function () use ($proyecto, $fase) {
            $fase->update(['estado' => 'completada', 'completada_at' => now()]);

            // La siguiente fase pendiente arranca automáticamente
            $siguiente = $proyecto->fases()->where('estado', 'pendiente')->where('orden', '>', $fase->orden)->first();
            $siguiente?->update(['estado' => 'en_curso', 'iniciada_at' => now()]);

            $proyecto->recalcularDesdeFases();
            return $siguiente;
        });

        LogAuditoria::registrar('Proyectos', 'Fases', "Se completó la fase \"{$fase->nombre}\" del proyecto: {$proyecto->nombre}");
        $mensaje = $siguiente
            ? "Fase \"{$fase->nombre}\" completada. Ahora toca: \"{$siguiente->nombre}\"."
            : "Fase \"{$fase->nombre}\" completada. ¡El proyecto terminó todas sus fases!";
        return $this->volver($proyecto, $mensaje);
    }

    public function destroy(ProyectoInvestigacion $proyecto, ProyectoFase $fase)
    {
        $this->autorizar($proyecto);
        abort_unless($fase->proyecto_id === $proyecto->id, 404);

        if ($fase->estado !== 'pendiente') {
            return $this->error($proyecto, 'Solo se pueden quitar fases que no se han iniciado.');
        }

        DB::transaction(function () use ($proyecto, $fase) {
            $fase->delete();
            // Renumerar para que el orden quede consecutivo
            $proyecto->fases()->get()->values()->each(fn ($f, $i) => $f->update(['orden' => $i + 1]));
            $proyecto->recalcularDesdeFases();
        });

        LogAuditoria::registrar('Proyectos', 'Fases', "Se quitó la fase \"{$fase->nombre}\" del proyecto: {$proyecto->nombre}");
        return $this->volver($proyecto, "Fase \"{$fase->nombre}\" quitada.");
    }
}
