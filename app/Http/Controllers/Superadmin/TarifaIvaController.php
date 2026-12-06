<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\LogAuditoria;
use App\Models\TarifaIva;
use App\Models\TarifaIvaVigencia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TarifaIvaController extends Controller
{
    private function soloSuperadmin(): void
    {
        if (auth()->user()->role_id !== 1) abort(403);
    }

    public function index(Request $request)
    {
        $this->soloSuperadmin();

        $query = TarifaIva::with(['vigencias', 'creador'])->orderBy('porcentaje');

        if ($request->input('estado') !== null && $request->input('estado') !== '') {
            $query->where('activo', (bool) $request->input('estado'));
        }

        $tarifas = $query->get();

        $stats = [
            'total'     => TarifaIva::count(),
            'activas'   => TarifaIva::where('activo', true)->count(),
            'inactivas' => TarifaIva::where('activo', false)->count(),
            'vigentes'  => TarifaIva::vigentesEn(today())->count(),
        ];

        return view('superadmin.tarifas_iva.index', compact('tarifas', 'stats'));
    }

    public function store(Request $request)
    {
        $this->soloSuperadmin();

        $data = $request->validate([
            'nombre'       => ['required', 'string', 'min:3', 'max:100'],
            'porcentaje'   => ['required', 'numeric', 'min:0', 'max:100', 'unique:tarifas_iva,porcentaje'],
            'descripcion'  => ['nullable', 'string', 'max:255'],
            'fecha_inicio' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'nombre.required'             => 'El nombre de la tarifa es obligatorio.',
            'nombre.min'                  => 'El nombre debe tener al menos 3 caracteres.',
            'porcentaje.required'         => 'El porcentaje de IVA es obligatorio.',
            'porcentaje.numeric'          => 'El porcentaje debe ser un número.',
            'porcentaje.min'              => 'El IVA no puede ser negativo.',
            'porcentaje.max'              => 'El IVA no puede superar el 100%.',
            'porcentaje.unique'           => 'Ya existe una tarifa con ese porcentaje. Si está inactiva, actívala en lugar de crear otra.',
            'fecha_inicio.required'       => 'La fecha de inicio de vigencia es obligatoria.',
            'fecha_inicio.after_or_equal' => 'El IVA no se puede aplicar hacia atrás: la fecha de inicio debe ser hoy o una fecha futura.',
        ]);

        $tarifa = DB::transaction(function () use ($data) {
            $tarifa = TarifaIva::create([
                'nombre'      => $data['nombre'],
                'porcentaje'  => round((float) $data['porcentaje'], 2),
                'descripcion' => $data['descripcion'] ?? null,
                'activo'      => true,
                'created_by'  => auth()->id(),
            ]);

            $tarifa->vigencias()->create([
                'fecha_inicio' => $data['fecha_inicio'],
                'fecha_fin'    => null,
            ]);

            return $tarifa;
        });

        LogAuditoria::registrar('Tarifas IVA', 'crear',
            "Creó la tarifa de IVA '{$tarifa->nombre}' ({$tarifa->porcentaje}%) vigente desde {$data['fecha_inicio']}.");

        return redirect()->route('superadmin.productos.tarifas-iva.index')
                         ->with('success', 'Tarifa de IVA creada correctamente.');
    }

    /** Solo se editan nombre y descripción: el porcentaje y las fechas no se tocan. */
    public function update(Request $request, TarifaIva $tarifa)
    {
        $this->soloSuperadmin();

        if ($request->has('porcentaje') && round((float) $request->input('porcentaje'), 2) !== round((float) $tarifa->porcentaje, 2)) {
            return back()->with('error', 'El porcentaje de una tarifa no se puede modificar. Crea una nueva tarifa y desactiva la anterior.');
        }

        $data = $request->validate([
            'nombre'      => ['required', 'string', 'min:3', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.required' => 'El nombre de la tarifa es obligatorio.',
            'nombre.min'      => 'El nombre debe tener al menos 3 caracteres.',
        ]);

        $tarifa->update($data);

        LogAuditoria::registrar('Tarifas IVA', 'editar',
            "Editó los datos de la tarifa de IVA {$tarifa->porcentaje}% ('{$tarifa->nombre}').");

        return redirect()->route('superadmin.productos.tarifas-iva.index')
                         ->with('success', 'Tarifa de IVA actualizada.');
    }

    /**
     * Activa o desactiva una tarifa sin alterar el pasado:
     *  - Desactivar: el periodo abierto se cierra en el día anterior (desde hoy ya no aplica).
     *    Si el periodo aún no había empezado (programado a futuro) se elimina.
     *  - Activar: se abre un periodo nuevo desde hoy (o se continúa el que cerró ayer).
     */
    public function toggleActivo(TarifaIva $tarifa)
    {
        $this->soloSuperadmin();

        $hoy  = today();
        $ayer = today()->subDay();

        DB::transaction(function () use ($tarifa, $hoy, $ayer) {
            if ($tarifa->activo) {
                $abierta = $tarifa->vigenciaAbierta();
                if ($abierta) {
                    if ($abierta->fecha_inicio->gte($hoy)) {
                        // Empieza hoy o en el futuro: se retira sin tocar días anteriores
                        $abierta->delete();
                    } else {
                        $abierta->update(['fecha_fin' => $ayer->toDateString()]);
                    }
                }
                $tarifa->update(['activo' => false]);
            } else {
                $ultima = TarifaIvaVigencia::where('tarifa_iva_id', $tarifa->id)
                    ->orderByDesc('fecha_inicio')
                    ->first();

                if ($ultima && $ultima->fecha_fin && $ultima->fecha_fin->isSameDay($ayer)) {
                    // Se había cerrado ayer: continúa sin hueco
                    $ultima->update(['fecha_fin' => null]);
                } else {
                    $tarifa->vigencias()->create([
                        'fecha_inicio' => $hoy->toDateString(),
                        'fecha_fin'    => null,
                    ]);
                }
                $tarifa->update(['activo' => true]);
            }
        });

        $estado = $tarifa->activo ? 'activó' : 'desactivó';
        LogAuditoria::registrar('Tarifas IVA', $tarifa->activo ? 'activar' : 'desactivar',
            "Se {$estado} la tarifa de IVA {$tarifa->porcentaje}% ('{$tarifa->nombre}') a partir del " . $hoy->format('d/m/Y') . '.');

        return back()->with('success', "Tarifa de IVA {$tarifa->porcentaje}% " . ($tarifa->activo ? 'activada' : 'desactivada') . ' desde hoy. Las ventas anteriores conservan su IVA.');
    }
}
