<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Tarifa de IVA administrable.
 *
 * Reglas:
 *  - El porcentaje no se modifica una vez creado (para otro valor se crea una tarifa nueva).
 *  - La vigencia se guarda por periodos (tarifas_iva_vigencias). Activar abre un periodo
 *    desde hoy; desactivar lo cierra en el día anterior. Los periodos pasados nunca se
 *    reescriben, así que el IVA no se puede cambiar desde el día del cambio hacia atrás.
 *  - Una venta solo puede usar tarifas vigentes en la fecha de la venta.
 */
class TarifaIva extends Model
{
    protected $table = 'tarifas_iva';

    protected $fillable = ['nombre', 'porcentaje', 'descripcion', 'activo', 'created_by'];

    protected function casts(): array
    {
        return [
            'porcentaje' => 'float',
            'activo'     => 'boolean',
        ];
    }

    public function vigencias()
    {
        return $this->hasMany(TarifaIvaVigencia::class, 'tarifa_iva_id')->orderBy('fecha_inicio');
    }

    public function creador()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Vigencia abierta (sin fecha fin), si existe. */
    public function vigenciaAbierta(): ?TarifaIvaVigencia
    {
        return $this->vigencias()->whereNull('fecha_fin')->first();
    }

    /** Tarifas vigentes en una fecha dada. */
    public function scopeVigentesEn(Builder $query, $fecha): Builder
    {
        $dia = Carbon::parse($fecha)->toDateString();

        return $query->whereHas('vigencias', function ($q) use ($dia) {
            $q->whereDate('fecha_inicio', '<=', $dia)
              ->where(function ($q2) use ($dia) {
                  $q2->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', $dia);
              });
        });
    }

    /** Porcentajes vigentes en una fecha, normalizados a float. */
    public static function porcentajesVigentesEn($fecha): array
    {
        return static::vigentesEn($fecha)
            ->orderBy('porcentaje')
            ->pluck('porcentaje')
            ->map(fn ($p) => round((float) $p, 2))
            ->all();
    }

    /** Datos para el formulario de ventas (JS): tarifas con sus periodos de vigencia. */
    public static function paraJs(): array
    {
        return static::with('vigencias')
            ->orderBy('porcentaje')
            ->get()
            ->map(fn (TarifaIva $t) => [
                'porcentaje' => round((float) $t->porcentaje, 2),
                'nombre'     => $t->nombre,
                'vigencias'  => $t->vigencias->map(fn ($v) => [
                    'inicio' => $v->fecha_inicio?->toDateString(),
                    'fin'    => $v->fecha_fin?->toDateString(),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * Valida que cada ítem de una venta use un IVA vigente en la fecha de la venta.
     *
     * @param array $items             Ítems del request (con 'porcentaje_iva').
     * @param mixed $fechaVenta        Fecha de la venta.
     * @param array $permitidosExtra   Porcentajes ya registrados en la venta original (edición).
     */
    public static function validarItemsVenta(array $items, $fechaVenta, array $permitidosExtra = []): void
    {
        $permitidos = array_merge(
            static::porcentajesVigentesEn($fechaVenta),
            array_map(fn ($p) => round((float) $p, 2), $permitidosExtra)
        );

        $fechaTexto = Carbon::parse($fechaVenta)->format('d/m/Y');
        $errores = [];

        foreach (array_values($items) as $idx => $item) {
            $pct = isset($item['porcentaje_iva']) && $item['porcentaje_iva'] !== ''
                ? round((float) $item['porcentaje_iva'], 2)
                : 0.0;

            if (!in_array($pct, $permitidos, true)) {
                $errores[] = 'Ítem #' . ($idx + 1) . ": el IVA del {$pct}% no estaba vigente el {$fechaTexto}. "
                           . 'Solo se pueden usar tarifas de IVA vigentes en la fecha de la venta.';
            }
        }

        if ($errores) {
            throw ValidationException::withMessages(['items' => $errores]);
        }
    }
}
