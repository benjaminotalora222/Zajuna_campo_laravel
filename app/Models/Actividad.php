<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Actividad extends Model
{
    protected $table = 'actividad';

    protected $fillable = [
        'tipo', 'tema', 'descripcion', 'progreso', 'fecha_hora',
        'duracion', 'espacio_fisico', 'responsable', 'responsable_id',
        'estado', 'fecha_limite', 'proyecto_id', 'evento_id',
        'documento', 'documento_nombre', 'documentos',
        'orientador', 'participantes', 'no_planeada', 'fotos', 'asistencia',
    ];

    /** Tipos de actividad (los mismos del cronograma). */
    public const TIPOS = [
        'transferencia'  => 'Transferencia',
        'show'           => 'Show',
        'capacitacion'   => 'Capacitación',
        'visita_tecnica' => 'Visita técnica',
        'reunion'        => 'Reunión',
        'otro'           => 'Otro',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora'   => 'datetime',
            'fecha_limite' => 'date',
            'documentos'   => 'array',
            'fotos'        => 'array',
            'asistencia'   => 'array',
            'no_planeada'  => 'boolean',
            'participantes'=> 'integer',
        ];
    }

    public function proyecto()
    {
        return $this->belongsTo(ProyectoInvestigacion::class, 'proyecto_id');
    }

    public function responsableUser()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function evento()
    {
        return $this->belongsTo(Evento::class, 'evento_id');
    }

    // ── Registro de la ejecución (HU OPE-007) ─────────────────

    /**
     * Reglas de los datos de ejecución. Cuando la actividad queda "finalizado"
     * se exigen fecha, duración, orientador y participantes.
     */
    public static function reglasEjecucion($request): array
    {
        $fin = 'required_if:estado,finalizado';
        return [
            'tipo'                  => ['nullable', 'in:' . implode(',', array_keys(self::TIPOS))],
            'fecha_hora'            => ['nullable', $fin, 'date', 'before_or_equal:' . now()->addYear()->toDateString()],
            'duracion'              => ['nullable', $fin, 'integer', 'min:1', 'max:1440'],
            'orientador'            => ['nullable', $fin, 'string', 'min:3', 'max:150', 'regex:/^\p{L}[\p{L}\s\-\.\']*$/u'],
            'participantes'         => ['nullable', $fin, 'integer', 'min:0', 'max:100000'],
            'no_planeada'           => ['nullable', 'boolean'],
            'fotos'                 => ['nullable', 'array', 'max:20'],
            'fotos.*'               => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'asistencia'            => ['nullable', 'array', 'max:10'],
            'asistencia.*'          => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:20480'],
            'eliminar_fotos'        => ['nullable', 'array'],
            'eliminar_fotos.*'      => ['string'],
            'eliminar_asistencia'   => ['nullable', 'array'],
            'eliminar_asistencia.*' => ['string'],
        ];
    }

    public static function mensajesEjecucion(): array
    {
        return [
            'tipo.in'                    => 'El tipo de actividad no es válido.',
            'fecha_hora.required_if'     => 'Para finalizar la actividad indica la fecha en que se realizó.',
            'fecha_hora.date'            => 'La fecha de realización no es válida.',
            'duracion.required_if'       => 'Para finalizar la actividad indica cuánto duró (en minutos).',
            'duracion.integer'           => 'La duración debe ser un número entero de minutos.',
            'duracion.min'               => 'La duración debe ser de al menos 1 minuto.',
            'duracion.max'               => 'La duración no puede superar 1440 minutos (24 horas).',
            'orientador.required_if'     => 'Para finalizar la actividad escribe el nombre de quien la orientó.',
            'orientador.min'             => 'El nombre del orientador debe tener al menos 3 letras.',
            'orientador.regex'           => 'El nombre del orientador solo puede tener letras.',
            'participantes.required_if'  => 'Para finalizar la actividad indica cuántas personas participaron.',
            'participantes.integer'      => 'El número de participantes debe ser un número entero.',
            'participantes.min'          => 'El número de participantes no puede ser negativo.',
            'fotos.max'                  => 'Puedes subir máximo 20 fotos por actividad.',
            'fotos.*.image'              => 'El registro fotográfico solo acepta imágenes (JPG, PNG o WEBP).',
            'fotos.*.mimes'              => 'El registro fotográfico solo acepta imágenes (JPG, PNG o WEBP).',
            'fotos.*.max'                => 'Cada foto puede pesar máximo 10 MB.',
            'asistencia.max'             => 'Puedes subir máximo 10 archivos de lista de asistencia.',
            'asistencia.*.mimes'         => 'La lista de asistencia debe ser PDF, imagen, Word o Excel.',
            'asistencia.*.max'           => 'Cada archivo de asistencia puede pesar máximo 20 MB.',
        ];
    }

    /**
     * Completa $data con las fotos, la lista de asistencia y si la actividad fue o no planeada.
     */
    public static function completarEjecucion($request, array $data, ?self $actividad = null): array
    {
        unset($data['eliminar_fotos'], $data['eliminar_asistencia']);

        foreach (['fotos' => 'actividades/fotos', 'asistencia' => 'actividades/asistencia'] as $campo => $carpeta) {
            $archivos = $actividad?->{$campo} ?? [];

            $quitar = (array) $request->input("eliminar_{$campo}", []);
            if ($quitar) {
                $archivos = array_values(array_filter($archivos, function ($a) use ($quitar) {
                    if (in_array($a['path'], $quitar, true)) {
                        \Illuminate\Support\Facades\Storage::disk('public')->delete($a['path']);
                        return false;
                    }
                    return true;
                }));
            }

            foreach ((array) $request->file($campo, []) as $f) {
                if ($f && $f->isValid()) {
                    $archivos[] = [
                        'path'   => $f->store($carpeta, 'public'),
                        'nombre' => $f->getClientOriginalName(),
                        'tamano' => round($f->getSize() / 1024, 1) . ' KB',
                    ];
                }
            }
            $data[$campo] = array_values($archivos);
        }

        // Lo que viene del cronograma siempre es planeado
        $vieneDelCronograma = (bool) ($actividad?->evento_id);
        $data['no_planeada'] = !$vieneDelCronograma && $request->boolean('no_planeada');

        return $data;
    }

    /** Borra del disco las fotos y listas de asistencia (al eliminar la actividad). */
    public function borrarArchivosEjecucion(): void
    {
        foreach (array_merge($this->fotos ?? [], $this->asistencia ?? []) as $a) {
            if (!empty($a['path'])) \Illuminate\Support\Facades\Storage::disk('public')->delete($a['path']);
        }
    }

    /** Fecha a la que se asigna la actividad en los informes: realización, límite o registro. */
    public function getFechaReferenciaAttribute()
    {
        return $this->fecha_hora ?? $this->fecha_limite ?? $this->created_at;
    }

    // ── Dashboard de participación (HU ADM-010) ───────────────

    /**
     * Resumen de actividades y participantes de un año (y opcionalmente un mes y un tipo).
     * La fecha de cada actividad es la de realización; si no la tiene, la fecha límite o la de registro.
     */
    public static function resumenParticipacion(int $anio, ?int $mes = null, ?string $tipo = null): array
    {
        $fecha = 'COALESCE(fecha_hora, fecha_limite, created_at)';
        $base = self::query()
            ->whereRaw("YEAR({$fecha}) = ?", [$anio])
            ->when($tipo, fn($q) => $q->where('tipo', $tipo));

        $porMes = (clone $base)
            ->selectRaw("MONTH({$fecha}) as mes, COUNT(*) as actividades, COALESCE(SUM(participantes), 0) as participantes")
            ->groupBy('mes')->get()->keyBy('mes');

        $meses = collect(range(1, 12))->map(fn($m) => [
            'mes'           => $m,
            'nombre'        => ucfirst(\Illuminate\Support\Carbon::create($anio, $m, 1)->locale('es')->isoFormat('MMM')),
            'actividades'   => (int) ($porMes[$m]->actividades ?? 0),
            'participantes' => (int) ($porMes[$m]->participantes ?? 0),
        ]);

        $periodo = (clone $base)->when($mes, fn($q) => $q->whereRaw("MONTH({$fecha}) = ?", [$mes]));

        $porTipo = (clone $periodo)
            ->selectRaw("COALESCE(tipo, 'sin_tipo') as tipo, COUNT(*) as actividades, COALESCE(SUM(participantes), 0) as participantes")
            ->groupBy('tipo')->orderByDesc('participantes')->get()
            ->map(fn($r) => [
                'tipo'          => self::TIPOS[$r->tipo] ?? 'Sin tipo',
                'actividades'   => (int) $r->actividades,
                'participantes' => (int) $r->participantes,
            ]);

        $totalActividades = (int) (clone $periodo)->count();
        $conDato          = (int) (clone $periodo)->whereNotNull('participantes')->count();
        $totalPart        = (int) (clone $periodo)->sum('participantes');

        return [
            'anio'           => $anio,
            'mes'            => $mes,
            'tipo'           => $tipo,
            'meses'          => $meses,
            'por_tipo'       => $porTipo,
            'actividades'    => $totalActividades,
            'participantes'  => $totalPart,
            'promedio'       => $conDato ? round($totalPart / $conDato, 1) : 0,
            'no_planeadas'   => (int) (clone $periodo)->where('no_planeada', true)->count(),
            'sin_dato'       => $totalActividades - $conDato,
        ];
    }
}
