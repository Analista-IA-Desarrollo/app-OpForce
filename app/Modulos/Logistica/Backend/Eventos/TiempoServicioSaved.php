<?php

namespace App\Modulos\Logistica\Backend\Eventos;

use App\Modulos\Logistica\Backend\Controladores\DashboardTiempoServicioControlador;
use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Queue\SerializesModels;

class TiempoServicioSaved implements ShouldBroadcastNow
{
    use SerializesModels;

    public $model;

    private $iconosCalif = ['OK' => '🟢', 'NC' => '🔴'];

    /**
     * Create a new event instance.
     *
     * @return void
     */
    public function __construct(TiempoServicio $model)
    {
        $this->model = $model;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return Channel|array
     */
    public function broadcastOn()
    {
        return new PrivateChannel('tiemposservicios');
    }

    /**
     * Calcular la mediana del tiempo de servicio para los registros del dia y turno.
     *
     * @return float
     */
    private function getMedianTiempoServicio($fecha, $turno)
    {
        return TiempoServicio::select([
            \DB::raw('ROUND(CAST(PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY "TISE_METRICA") AS NUMERIC), 0) AS mediana'),
        ])->where('TISE_FECHAMEDICION', $fecha)
            ->whereNotNull('TISE_FINJORNADA')
            ->where('TISE_TURNO', $turno)
            ->first()->mediana;
    }

    public function broadcastWith()
    {
        $model = $this->model;
        $isNew = $model->wasRecentlyCreated;
        $ctrlHome = new DashboardTiempoServicioControlador;

        $countCantidadViajes = $isNew ? $ctrlHome->countCantidadViajes() : null;
        $countViajesCategoria = $isNew ? $ctrlHome->countViajesCategoria() : null;
        $sumPromedioTiempoViajes = $isNew ? null : $ctrlHome->sumPromedioTiempoViajes();
        $medianTiempoServicio = $isNew ? null : $this->getMedianTiempoServicio($model->TISE_FECHAMEDICION, $model->TISE_TURNO);

        return [
            'new' => $isNew,
            'countCantidadViajes' => $countCantidadViajes,
            'countViajesCategoria' => $countViajesCategoria,
            'sumPromedioTiempoViajes' => $sumPromedioTiempoViajes,
            'mediana' => $medianTiempoServicio,
            'TISE_ID' => $model->TISE_ID,
            'TERC_ID' => $model->TERC_ID,
            'TERC_NOMBRE' => $model->tercero->TERC_NOMBRE,
            'TISE_ANDEN' => $model->TISE_ANDEN,
            'TISE_VEHICULO' => $model->TISE_VEHICULO,
            'TISE_TURNO' => $model->TISE_TURNO,
            'TISE_PROCESO' => $model->TISE_PROCESO,
            'TISE_ORIGEN' => $model->TISE_ORIGEN,
            'TISE_DESTINO' => $model->TISE_DESTINO,
            'TISE_FECHAMEDICION' => $model->TISE_FECHAMEDICION,
            'TISE_INICIOJORNADA' => $model->TISE_INICIOJORNADA,
            'TISE_FINJORNADA' => $model->TISE_FINJORNADA,
            'TISE_METRICA' => $model->TISE_METRICA,
        ];
    }
}
