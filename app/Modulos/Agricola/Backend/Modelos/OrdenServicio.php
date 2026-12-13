<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\Zona;
use Illuminate\Support\Arr;

class OrdenServicio extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENESSERVICIOS';

    protected $primaryKey = 'ORSE_ID';

    protected $filterKey = 'ORSE_ID';

    protected $sqlConcatDatosCompleto;

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORSE_FECHACREADO';

    const UPDATED_AT = 'ORSE_FECHAMODIFICADO';

    const DELETED_AT = 'ORSE_FECHAELIMINADO';

    protected $appends = ['class_status', 'text_status', 'avance_pctg'];

    protected $fillable = [
        'CLIE_ID',
        'CLCO_ID',
        'ZONA_ID',
        'SERV_ID',
        'TERC_ID',
        'ORSE_FECHASOLICITUD',
        'ORSE_FECHACUMPLIMIENTO',
        'ORSE_FECHACIERRE',
        'ORSE_OBSERVACIONES',
    ];

    protected $noUppercase = [
    ];

    public function __construct()
    {
        $this->sqlConcatDatosCompleto = expression_concat(['ORSE_ID', 'CLIE_RAZONSOCIAL', 'ZONA_DESCRIPCION', 'SERV_DESCRIPCION', 'ORSE_FECHACUMPLIMIENTO'], 'ORSE_DATOS', null, ' | ');
        parent::__construct();
    }

    public static function rules($id = 0)
    {
        return [
            // 'CLIE_ID' => ['required', static::uniqueWith($id, ['ZONA_ID', 'SERV_ID', 'ORSE_FECHASOLICITUD'])],
            'CLIE_ID' => ['nullable', 'numeric'],
            'CLCO_ID' => ['nullable', 'numeric'],
            'ZONA_ID' => ['required', 'numeric'],
            'SERV_ID' => ['required', 'numeric'],
            'TERC_ID' => ['required', 'numeric'],
            'ORSE_FECHASOLICITUD' => ['required', 'date'],
            'ORSE_FECHACUMPLIMIENTO' => ['required', 'date'],
            'ORSE_FECHACIERRE' => ['nullable', 'date'],
            'ORSE_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public static function rulesCommon()
    {
        $rules = static::rules();

        return Arr::except($rules, ['ZONA_ID']);
    }

    /**
     * Agrega los filtros a la consulta con los parámetros recibidos.
     *
     * @return Builder
     */
    public function scopeAddFilters($query, array $filters)
    {
        if (! empty($filters['fechaIni']) && ! empty($filters['fechaFin'])) {
            $query->whereBetween('ORSE_FECHACREADO', [$filters['fechaIni'], $filters['fechaFin']]);
        } else {
            if (! empty($filters['fechaIni'])) {
                $query->where('ORSE_FECHACREADO', '>=', $filters['fechaIni']);
            }

            if (! empty($filters['fechaFin'])) {
                $query->where('ORSE_FECHACREADO', '<=', $filters['fechaFin']);
            }
        }

        return $query;
    }

    /**
     * @return Builder
     */
    public function scopeWhereActivos($query, $clienteId = null)
    {
        $query->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ORDENESSERVICIOS.CLIE_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'ORDENESSERVICIOS.ZONA_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->orderBy('ORDENESSERVICIOS.ORSE_ID', 'DESC')
            ->select([
                'ORDENESSERVICIOS.ORSE_ID',
                $this->sqlConcatDatosCompleto,
                'ORDENESSERVICIOS.CLIE_ID',
                'ORDENESSERVICIOS.CLCO_ID',
                'ORDENESSERVICIOS.ZONA_ID',
            ])
            ->whereNull('ORSE_FECHACIERRE');

        if ($clienteId) {
            $query->where('ORDENESSERVICIOS.CLIE_ID', $clienteId);
        }

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query->where('ORDENESSERVICIOS.ORSE_CREADOPOR', $user->username);
        }

        return $query;
    }

    public function getClassStatusAttribute()
    {
        $status = ($this->ORSE_FECHACIERRE != null && $this->ORSE_FECHACIERRE != '') ? 'success' : 'primary';

        return $status;
    }

    public function getTextStatusAttribute()
    {
        $textStatus = 'ABIERTA';
        if ($this->ORSE_FECHACIERRE != null && $this->ORSE_FECHACIERRE != '') {
            $textStatus = 'CERRADA';
        }

        return $textStatus;
    }

    public function getAvancePctgAttribute()
    {
        $ordenesRecursos = OrdenRecurso::where('ORSE_ID', $this->ORSE_ID)->get()->pluck('avance_pctg');
        $totalRegistros = $ordenesRecursos->count() * 100;
        $avanceAcumulado = $ordenesRecursos->sum();
        $porcentajeAvance = $totalRegistros == 0 ? 0 : ($avanceAcumulado / $totalRegistros) * 100;

        return $porcentajeAvance > 0
            ? round($porcentajeAvance, 2).'%'
            : 0;
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    public function contrato()
    {
        $foreingKey = 'CLCO_ID';

        return $this->belongsTo(ClienteContrato::class, $foreingKey);
    }

    public function zona()
    {
        $foreingKey = 'ZONA_ID';

        return $this->belongsTo(Zona::class, $foreingKey);
    }

    public function servicio()
    {
        $foreingKey = 'SERV_ID';

        return $this->belongsTo(Servicio::class, $foreingKey);
    }

    public function responsable()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function ordenesrecursos()
    {
        $foreingKey = 'ORSE_ID';

        return $this->hasMany(OrdenRecurso::class, $foreingKey);
    }

    public function tarifas()
    {
        return $this->hasManyThrough(
            Tarifa::class,
            OrdenRecurso::class,
            'ORSE_ID', // clave foránea en ORDENESRECURSOS que se refiere a ORDENSERVICIO
            'TARI_ID', // clave foránea en ORDENESRECURSOS que se refiere a TARIFAS
            'ORSE_ID', // clave primaria en ORDENSERVICIO
            'TARI_ID'  // clave primaria en TARIFAS
        );
    }

    public function ordenesanotaciones()
    {
        $foreingKey = 'ORSE_ID';

        return $this->hasMany(OrdenAnotacion::class, $foreingKey);
    }

    public function ordenesplaneaciones()
    {
        $foreingKey = 'ORSE_ID';

        return $this->hasMany(OrdenPlaneacion::class, $foreingKey);
    }
}
