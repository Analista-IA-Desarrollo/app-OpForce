<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Ciudad extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'CIUDADES';

    protected $primaryKey = 'CIUD_ID';

    protected $filterKey = 'CIUD_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CIUD_FECHACREADO';

    const UPDATED_AT = 'CIUD_FECHAMODIFICADO';

    const DELETED_AT = 'CIUD_FECHAELIMINADO';

    protected $appends = ['ciudad_dpto'];

    protected $fillable = [
        'CIUD_CODIGO',
        'CIUD_NOMBRE',
        'DEPA_ID',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'CIUD_CODIGO' => ['required', 'numeric'],
            'CIUD_NOMBRE' => ['required', 'max:300', static::uniqueWith($id, ['CIUD_CODIGO'])],
            'DEPA_ID' => ['required', 'numeric'],
        ];

        return $rules;
    }

    public function departamento()
    {
        $foreingKey = 'DEPA_ID';

        return $this->belongsTo(Departamento::class, $foreingKey);
    }

    public function getCiudadDptoAttribute()
    {
        $dpto = $this->DEPA_NOMBRE ?? $this->departamento->DEPA_NOMBRE;
        $pais = $this->PAIS_NOMBRE ?? $this->departamento->pais->PAIS_NOMBRE;

        return $this->CIUD_NOMBRE.' ('.$dpto.' - '.$pais.')';
    }

    public function scopeWithDpto($query)
    {
        return $query
            ->join('DEPARTAMENTOS as d', 'd.DEPA_ID', '=', 'CIUDADES.DEPA_ID')
            ->join('PAISES as p', function ($join) {
                $join->on('p.PAIS_ID', '=', 'd.PAIS_ID');
                $join->where('p.PAIS_ENABLED', true);
            })
            ->select([
                'CIUD_ID',
                'CIUD_NOMBRE',
                'd.DEPA_ID',
                expression_concat(['CIUD_NOMBRE', 'DEPA_NOMBRE', 'PAIS_ISO3'], 'CIUD_NOMBRE', null, ' - '),
            ])
            ->orderBy('p.PAIS_ISO3')
            ->orderBy('d.DEPA_NOMBRE')
            ->orderBy('CIUDADES.CIUD_NOMBRE');
    }
}
