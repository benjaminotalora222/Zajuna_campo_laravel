<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenPedido extends Model
{
    protected $table = 'ordenpedido';

    protected $fillable = [
        'numero_orden',
        'proveedor_id',
        'producto_id',
        'stock_actual',
        'stock_minimo',
        'cantidad_solicitada',
        'cantidad_comprada',
        'estado',
        'fecha_generacion',
        'fecha_envio',
        'fecha_recepcion',
        'correo_destino',
        'observaciones',
        'detalles',
        'user_id',
        'recibido_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_generacion' => 'datetime',
            'fecha_envio'      => 'datetime',
            'fecha_recepcion'  => 'datetime',
            'detalles'         => 'array',
        ];
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receptor()
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }

    /**
     * Productos de la orden con la cantidad solicitada (fija) y la comprada (si ya se recibió).
     */
    public function itemsRecepcion(): array
    {
        $detalles = is_array($this->detalles) && count($this->detalles)
            ? $this->detalles
            : [[
                'producto_id' => $this->producto_id,
                'nombre'      => $this->producto?->nombre ?? 'Producto',
                'unidad'      => $this->producto?->unidad,
                'cantidad'    => $this->cantidad_solicitada,
            ]];

        // Productos que aún existen (una orden vieja puede apuntar a un producto ya eliminado)
        $existentes = Producto::whereIn('id', array_map(fn ($d) => (int) ($d['producto_id'] ?? 0), $detalles))
            ->pluck('id')
            ->all();

        return array_values(array_map(fn ($d) => [
            'producto_id'         => (int) ($d['producto_id'] ?? 0),
            'nombre'              => $d['nombre'] ?? 'Producto',
            'unidad'              => $d['unidad'] ?? null,
            'cantidad_solicitada' => (int) ($d['cantidad'] ?? $this->cantidad_solicitada ?? 0),
            'cantidad_comprada'   => isset($d['cantidad_comprada']) ? (int) $d['cantidad_comprada'] : null,
            'producto_existe'     => in_array((int) ($d['producto_id'] ?? 0), $existentes, true),
        ], $detalles));
    }

    public function notificaciones()
    {
        return $this->hasMany(NotificacionProveedor::class, 'orden_pedido_id');
    }

    public static function generarNumeroOrden(): string
    {
        $prefijo = 'ORD-' . date('Ym') . '-';
        $conteoMes = static::where('numero_orden', 'like', $prefijo . '%')->count();
        $numero = str_pad((string)($conteoMes + 1), 4, '0', STR_PAD_LEFT);
        $codigo = $prefijo . $numero;

        while (static::where('numero_orden', $codigo)->exists()) {
            $conteoMes++;
            $numero = str_pad((string)($conteoMes + 1), 4, '0', STR_PAD_LEFT);
            $codigo = $prefijo . $numero;
        }

        return $codigo;
    }
}

