<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioConfirmada;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioPorAutorizar;
use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioRechazada;
use App\Nucleo\Backend\Modelos\Proveedor;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Inventario extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'INVENTARIOS';

    protected $primaryKey = 'INVE_ID';

    protected $filterKey = 'INVE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'INVE_FECHACREADO';

    const UPDATED_AT = 'INVE_FECHAMODIFICADO';

    const DELETED_AT = 'INVE_FECHAELIMINADO';

    protected $fillable = [
        'INVE_TIPOMOVIMIENTO',
        'BODE_ID',
        'PROV_ID',
        'PROD_ID',
        'TADO_ID',
        'INVE_CANTIDAD',
        'INVE_VALORTOTAL',
        'INVE_FECHAPROCESO',
        'INVE_FECHACIERRE',
        'INVE_ESTADO',
        'INVE_OBSERVACIONES',
        'INVE_BATCHROW',
        'INVE_BATCHTOTALROWS',
        'INVE_BATCHDATETIME',
        'INVE_FECHANOTIFICACION',
    ];

    public static function rules($id = 0)
    {
        return [
            'BODE_ID' => ['numeric', 'required'],
            'PROV_ID' => ['numeric', 'required'],
            'PROD_ID' => ['numeric', 'required'],
            'TADO_ID' => ['numeric', 'required'],
            'INVE_CANTIDAD' => ['numeric', 'required'],
            'INVE_VALORTOTAL' => ['numeric', 'required'],
            'INVE_FECHAPROCESO' => ['date', 'required'],
            'INVE_FECHACIERRE' => ['date', 'nullable'],
            'INVE_TIPOMOVIMIENTO' => ['max:50', 'required'],
            'INVE_ESTADO' => ['max:50', 'required'],
            'INVE_OBSERVACIONES' => ['max:300', 'nullable'],
            'INVE_BATCHDATETIME' => ['date', 'nullable'],
            'INVE_FECHANOTIFICACION' => ['date', 'nullable'],
        ];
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

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    public function talla()
    {
        $foreingKey = 'TADO_ID';

        return $this->belongsTo(TallaDotacion::class, $foreingKey);
    }

    /**
     * Adicionar acciones al evento disparado en la creación del modelo.
     *
     * @return void
     */
    protected static function addEventCreated($model)
    {
        static::sendEmail($model);
    }

    /**
     * Adicionar acciones al evento disparado en la modificación del modelo.
     *
     * @return void
     */
    protected static function addEventUpdated($model)
    {
        static::sendEmail($model);
    }

    /**
     * Enviar email a compras cuando se confirma una orden
     */
    private static function sendEmail($model)
    {
        // Si el item fue creado desde ajax (carga Excel), no se envía correo mediante evento.
        // Será enviado mediante job.
        // !isset($model->INVE_BATCHROW) && $model->INVE_BATCHROW>=$model->INVE_BATCHTOTALROWS
        if (current_route_action() === 'createFromAjax') {
            return null;
        }

        if ($model->wasRecentlyCreated || $model->wasChanged('INVE_ESTADO')) {
            $estadoInventario = $model->INVE_ESTADO;
            $emailsCompras = User::role(['compras', 'compras-admin'])->pluck('email')->toArray();
            $cedulas = explode(',', $model->bodega->BODE_OBSERVACIONES);
            $mailUsers = User::whereIn('cedula', $cedulas)->select('email')->get()->toArray();
            $mailUserEmails = array_column($mailUsers, 'email');
            $emailsCompras = array_merge($emailsCompras, $mailUserEmails);

            switch ($estadoInventario) {
                case 'CONFIRMADA':
                    SendEmailInventarioConfirmada::dispatch($model, $emailsCompras);
                    break;
                case 'POR CONFIRMAR':
                    SendEmailInventarioPorAutorizar::dispatch($model, $emailsCompras);
                    break;
                case 'RECHAZADA':
                    SendEmailInventarioRechazada::dispatch($model, $emailsCompras);
                    break;
            }

            // Marcar como notificado individualmente
            $model->withoutEvents(function () use ($model) {
                $model->update(['INVE_FECHANOTIFICACION' => now()]);
            });
        }
    }
}
