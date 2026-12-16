<?php

namespace App\Http\Controllers\Operativo;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\LogAuditoria;
use App\Models\ProyectoInvestigacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ActividadController extends Controller
{
    private function soloOperativo()
    {
        if (!in_array(auth()->user()->role_id, [1, 2])) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloOperativo();

        $query = Actividad::with(['proyecto', 'responsableUser', 'evento'])->latest();

        if (auth()->user()->role_id === 2) {
            $query->where(function ($q) {
                $q->where('responsable_id', auth()->id())
                  ->orWhere('responsable', auth()->user()->name);
            });
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('tema', 'like', "%{$search}%")
                  ->orWhere('descripcion', 'like', "%{$search}%")
                  ->orWhere('espacio_fisico', 'like', "%{$search}%")
                  ->orWhereHas('proyecto', fn($p) => $p->where('nombre', 'like', "%{$search}%"))
                  ->orWhereHas('evento', fn($e) => $e->where('titulo', 'like', "%{$search}%")->orWhere('espacio', 'like', "%{$search}%"));
            });
        }

        if ($proyectoId = $request->input('proyecto_id')) {
            $query->where('proyecto_id', $proyectoId);
        }

        if ($estado = $request->input('estado')) {
            $query->where('estado', $estado);
        }

        if ($fecha = $request->input('fecha')) {
            $query->whereDate('fecha_limite', $fecha);
        }

        $actividades = $query->paginate(10)->withQueryString();
        $proyectos   = auth()->user()->role_id === 2
            ? ProyectoInvestigacion::where('responsable_id', auth()->id())->orderBy('nombre')->get()
            : ProyectoInvestigacion::orderBy('nombre')->get();
        $usuarios    = auth()->user()->role_id === 2
            ? collect([auth()->user()])
            : User::where('activo', true)->orderBy('name')->get();

        return view('operativo.actividades.index', compact('actividades', 'proyectos', 'usuarios'));
    }

    public function store(Request $request)
    {
        $this->soloOperativo();

        $messages = [
            'tema.required'              => 'El tema o nombre de la actividad es obligatorio.',
            'tema.min'                   => 'El tema debe tener al menos 3 caracteres.',
            'tema.regex'                 => 'El tema o nombre de la actividad no puede comenzar con números.',
            'estado.required'            => 'El estado de la actividad es obligatorio.',
            'progreso.integer'           => 'El progreso debe ser un número entero entre 0 y 100.',
            'progreso.min'               => 'El progreso no puede ser menor a 0.',
            'progreso.max'               => 'El progreso no puede superar el 100%.',
            'fecha_limite.after_or_equal'=> 'La fecha límite no puede ser una fecha pasada.',
            'fecha_hora.after_or_equal'  => 'La fecha y hora no puede ser en el pasado.',
        ];

        $data = $request->validate(Actividad::reglasEjecucion($request) + [
            'tema'           => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion'    => 'nullable|string|max:1000',
            'proyecto_id'    => 'nullable|exists:proyectoinvestigacion,id',
            'responsable_id' => 'nullable|exists:users,id',
            'progreso'       => 'nullable|integer|min:0|max:100',
            'estado'         => 'required|in:pendiente,en_ejecucion,finalizado,pausado',
            'fecha_limite'   => 'nullable|date|after_or_equal:today',
            'documento'      => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480',
            'documentos'     => 'nullable|array',
            'documentos.*'   => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480',
        ], Actividad::mensajesEjecucion() + $messages);

        $docs = [];
        if ($request->hasFile('documentos')) {
            foreach ($request->file('documentos') as $doc) {
                if ($doc && $doc->isValid()) {
                    $docs[] = [
                        'path'   => $doc->store('actividades/documentos', 'public'),
                        'nombre' => $doc->getClientOriginalName(),
                        'tamano' => round($doc->getSize() / 1024, 1) . ' KB',
                    ];
                }
            }
        } elseif ($request->hasFile('documento')) {
            $file = $request->file('documento');
            $docs[] = [
                'path'   => $file->store('actividades/documentos', 'public'),
                'nombre' => $file->getClientOriginalName(),
                'tamano' => round($file->getSize() / 1024, 1) . ' KB',
            ];
        }

        $data['documentos'] = $docs;
        if (count($docs) > 0) {
            $data['documento']        = $docs[0]['path'];
            $data['documento_nombre'] = $docs[0]['nombre'];
        } else {
            $data['documento']        = null;
            $data['documento_nombre'] = null;
        }

        if (auth()->user()->role_id === 2) {
            $data['responsable_id'] = auth()->id();
            $data['responsable']    = auth()->user()->name;
        }

        $data = Actividad::completarEjecucion($request, $data);
        Actividad::create($data);
        LogAuditoria::registrar('Actividades', 'Creación', "Se creó la actividad: {$data['tema']}");

        return redirect()->route('operativo.actividades.index')
                         ->with('success', 'Actividad creada correctamente con sus documentos.');
    }

    public function update(Request $request, Actividad $actividad)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $actividad->responsable_id !== auth()->id() && $actividad->responsable !== auth()->user()->name) {
            abort(403, 'No tienes permiso para modificar esta actividad.');
        }

        $messages = [
            'tema.required'    => 'El tema o nombre de la actividad es obligatorio.',
            'tema.min'         => 'El tema debe tener al menos 3 caracteres.',
            'tema.regex'       => 'El tema o nombre de la actividad no puede comenzar con números.',
            'estado.required'  => 'El estado de la actividad es obligatorio.',
            'progreso.integer' => 'El progreso debe ser un número entero entre 0 y 100.',
            'progreso.min'     => 'El progreso no puede ser menor a 0.',
            'progreso.max'     => 'El progreso no puede superar el 100%.',
        ];

        $data = $request->validate(Actividad::reglasEjecucion($request) + [
            'tema'            => ['required', 'string', 'min:3', 'max:255', 'regex:/^\p{L}/u'],
            'descripcion'     => 'nullable|string|max:1000',
            'proyecto_id'     => 'nullable|exists:proyectoinvestigacion,id',
            'responsable_id'  => 'nullable|exists:users,id',
            'progreso'        => 'nullable|integer|min:0|max:100',
            'estado'          => 'required|in:pendiente,en_ejecucion,finalizado,pausado',
            'fecha_limite'    => 'nullable|date',
            'documento'       => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480',
            'documentos'      => 'nullable|array',
            'documentos.*'    => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,webp|max:20480',
            'eliminar_docs'   => 'nullable|array',
            'eliminar_docs.*' => 'nullable|string',
        ], Actividad::mensajesEjecucion() + $messages);

        // Documentos existentes
        $docs = $actividad->documentos ?? [];
        if (empty($docs) && $actividad->documento) {
            $docs = [[
                'path'   => $actividad->documento,
                'nombre' => $actividad->documento_nombre ?? 'Documento',
                'tamano' => '',
            ]];
        }

        // Eliminar los documentos seleccionados
        $eliminar = $request->input('eliminar_docs', []);
        if (!empty($eliminar)) {
            $docsFiltrados = [];
            foreach ($docs as $d) {
                if (in_array($d['path'],
                 $eliminar)) {
                    Storage::disk('public')->delete($d['path']);
                } else {
                    $docsFiltrados[] = $d;
                }
            }
            $docs = $docsFiltrados;
        }

        // Agregar nuevos documentos
        if ($request->hasFile('documentos')) {
            foreach ($request->file('documentos') as $doc) {
                if ($doc && $doc->isValid()) {
                    $docs[] = [
                        'path'   => $doc->store('actividades/documentos', 'public'),
                        'nombre' => $doc->getClientOriginalName(),
                        'tamano' => round($doc->getSize() / 1024, 1) . ' KB',
                    ];
                }
            }
        } elseif ($request->hasFile('documento')) {
            $file = $request->file('documento');
            $docs[] = [
                'path'   => $file->store('actividades/documentos', 'public'),
                'nombre' => $file->getClientOriginalName(),
                'tamano' => round($file->getSize() / 1024, 1) . ' KB',
            ];
        }

        $docs = array_values($docs);
        $data['documentos'] = $docs;
        if (count($docs) > 0) {
            $data['documento']        = $docs[0]['path'];
            $data['documento_nombre'] = $docs[0]['nombre'];
        } else {
            $data['documento']        = null;
            $data['documento_nombre'] = null;
        }

        if (auth()->user()->role_id === 2) {
            $data['responsable_id'] = auth()->id();
            $data['responsable']    = auth()->user()->name;
        }

        $data = Actividad::completarEjecucion($request, $data, $actividad);
        $actividad->update($data);
        LogAuditoria::registrar('Actividades', 'Actualización', "Se actualizó la actividad: {$actividad->tema}");

        return redirect()->route('operativo.actividades.index')
                         ->with('success', 'Actividad actualizada correctamente.');
    }

    public function destroy(Actividad $actividad)
    {
        $this->soloOperativo();

        if (auth()->user()->role_id === 2 && $actividad->responsable_id !== auth()->id() && $actividad->responsable !== auth()->user()->name) {
            abort(403, 'No tienes permiso para eliminar esta actividad.');
        }

        if ($actividad->documento) {
            Storage::disk('public')->delete($actividad->documento);
        }
        if (!empty($actividad->documentos)) {
            foreach ($actividad->documentos as $d) {
                if (!empty($d['path'])) Storage::disk('public')->delete($d['path']);
            }
        }

        $actividad->borrarArchivosEjecucion();
        $actividad->delete();
        LogAuditoria::registrar('Actividades', 'Eliminación', "Se eliminó la actividad: {$actividad->tema}");

        return redirect()->route('operativo.actividades.index')
                         ->with('success', 'Actividad eliminada.');
    }
}
