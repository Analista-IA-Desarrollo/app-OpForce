<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Tercero;

class Salida extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'SALIDAS';

    protected $primaryKey = 'SALI_ID';

    protected $filterKey = 'SALI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'SALI_FECHACREADO';

    const UPDATED_AT = 'SALI_FECHAMODIFICADO';

    const DELETED_AT = 'SALI_FECHAELIMINADO';

    protected $fillable = [
        'PROD_ID',
        'TADO_ID',
        'TERC_ID',
        'BODE_ID',
        'SALI_CANTIDAD',
        'SALI_FECHAPROCESO',
        'SALI_STOCKANTERIOR',
        'SALI_STOCKNUEVO',
        'SALI_OBSERVACIONES',
        'SUBB_ID',
    ];

    public static function rules($id = 0)
    {
        return [
            'PROD_ID' => ['numeric', 'required'],
            'TADO_ID' => ['numeric', 'required'],
            'TERC_ID' => ['numeric', 'required'],
            'BODE_ID' => ['numeric', 'required'],
            'SALI_CANTIDAD' => ['numeric', 'required', 'min:1'],
            'SALI_FECHAPROCESO' => ['date', 'required'],
            'SALI_OBSERVACIONES' => ['max:300'],
            'SUBB_ID' => ['numeric', 'nullable'],
        ];
    }

    /**
     * Adicionar acciones al evento disparado en la creación del modelo.
     *
     * @return void
     */
    protected static function addEventCreating($model)
    {
        $model->validateAndProcessStock();
    }

    /**
     * Adicionar acciones al evento disparado en la modificación del modelo.
     *
     * @return void
     */
    protected static function addEventUpdating($model)
    {
        // Para actualizaciones, manejamos el stock de manera diferente
        // ya que podría requerir reversar y re-aplicar
        $model->validateAndProcessStockOnUpdate();
    }

    /**
     * Validar y procesar stock para nuevas salidas
     */
    public function validateAndProcessStock()
    {
        // Validar stock disponible
        $validation = $this->validateStock();

        if ($validation['confirmacion'] > 0) {
            throw new \Exception($this->getStockValidationMessage($validation['confirmacion']));
        }

        // Establecer campos calculados
        $this->SALI_STOCKANTERIOR = $validation['cantidad'];
        $this->SALI_STOCKNUEVO = $validation['cantidad'] - $this->SALI_CANTIDAD;

        // Procesar el cambio en inventario (FIFO)
        $this->changeStock();

        return true;
    }

    /**
     * Validar stock disponible
     */
    public function validateStock()
    {
        $cantsolic = (int) $this->SALI_CANTIDAD;
        $cantstock = (int) Inventario::where('PROD_ID', $this->PROD_ID)
            ->where('BODE_ID', $this->BODE_ID)
            ->where('TADO_ID', $this->TADO_ID)
            ->whereIn('INVE_ESTADO', ['ACTIVO', 'CONFIRMADA'])
            ->sum('INVE_CANTIDAD');

        $confirmacion = 0;

        if ($cantstock == 0) {
            $confirmacion = 1;
        } elseif ($cantsolic > $cantstock) {
            $confirmacion = 2;
        }

        return [
            'confirmacion' => $confirmacion,
            'cantidad' => $cantstock,
        ];
    }

    /**
     * Procesar cambio en inventario usando FIFO
     */
    public function changeStock(): void
    {
        $cantSalida = (int) $this->SALI_CANTIDAD;

        // Obtener inventarios ordenados por FIFO (más antiguos primero)
        $inventarios = Inventario::where('PROD_ID', $this->PROD_ID)
            ->where('BODE_ID', $this->BODE_ID)
            ->where('TADO_ID', $this->TADO_ID)
            ->whereIn('INVE_ESTADO', ['ACTIVO', 'CONFIRMADA'])
            ->orderBy('INVE_FECHAPROCESO', 'asc')
            ->get();

        $cantPendiente = $cantSalida;

        foreach ($inventarios as $inventario) {
            if ($cantPendiente <= 0) {
                break;
            }

            if ($inventario->INVE_CANTIDAD >= $cantPendiente) {
                $inventario->INVE_CANTIDAD -= $cantPendiente;
                $cantPendiente = 0;
            } else {
                $cantPendiente -= $inventario->INVE_CANTIDAD;
                $inventario->INVE_CANTIDAD = 0;
                $inventario->INVE_ESTADO = 'INACTIVO';
            }

            if (! $inventario->save()) {
                throw new \Exception("Error crítico: No se pudo actualizar el inventario ID: {$inventario->INVE_ID}");
            }
        }

        if ($cantPendiente > 0) {
            throw new \Exception("Error de consistencia: No se pudo descontar toda la cantidad. Pendiente: $cantPendiente");
        }
    }

    /**
     * Mensajes de error para validaciones de stock
     */
    private function getStockValidationMessage($confirmationCode)
    {
        switch ($confirmationCode) {
            case 1:
                return 'No quedan unidades en stock';
            case 2:
                return 'No hay cantidad disponible en stock para la solicitud.';
            default:
                return 'Error no controlado en validación de stock.';
        }
    }

    /**
     * Validar y procesar stock para actualizaciones
     */
    public function validateAndProcessStockOnUpdate()
    {
        // Si los campos críticos no cambiaron, no hacer nada
        if (! $this->isDirty(['SALI_CANTIDAD', 'PROD_ID', 'BODE_ID', 'TADO_ID'])) {
            return true;
        }

        // Para actualizaciones, necesitamos reversar el stock anterior
        // y aplicar el nuevo. Esto es más complejo y puede requerir
        // una implementación específica según tus necesidades.

        throw new \Exception('La actualización de salidas con cambios en cantidad/producto no está permitida por el momento.');
        // Alternativa: Implementar lógica completa de reverso y re-aplicación
        // $this->reverseStock();
        // return $this->validateAndProcessStock();
    }

    /**
     * Obtener el empleado relacionado
     */
    public function getEmpleadoAttribute()
    {
        return $this->tercero->empleado ?? null;
    }

    public function bodega()
    {
        $foreingKey = 'BODE_ID';

        return $this->belongsTo(Bodega::class, $foreingKey);
    }

    public function producto()
    {
        $foreingKey = 'PROD_ID';

        return $this->belongsTo(Producto::class, $foreingKey);
    }

    public function talla()
    {
        $foreingKey = 'TADO_ID';

        return $this->belongsTo(TallaDotacion::class, $foreingKey);
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function subbodega()
    {
        $foreingKey = 'SUBB_ID';

        return $this->belongsTo(Subbodega::class, $foreingKey);
    }
}
