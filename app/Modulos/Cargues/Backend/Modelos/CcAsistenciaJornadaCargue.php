<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcAsistenciaJornadaCargue extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_ASISTENCIAS_JORNADAS_CARGUES';

    protected $primaryKey = 'CASI_ID';

    protected $filterKey = 'CASI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CASI_FECHACREADO';

    const UPDATED_AT = 'CASI_FECHAMODIFICADO';

    const DELETED_AT = 'CASI_FECHAELIMINADO';

    protected $fillable = [
        'TERC_ID',
        'CARG_ID',
        'PLNT_ID',
        'CASI_TIPO_PERSONAL',
        'CASI_TIPO_JORNADA',
        'CASI_DIA_DESCANSO',
        'CASI_GRUPO',
        'CASI_FECHA',
        'CASI_HORAENTRADA',
        'CASI_HORASALIDA',
        'CASI_HORASTRABAJADAS',
        'CASI_HORASEXTRAS',
        'CASI_HORASEXTRASDIURNAS',
        'CASI_HORASEXTRASNOCTURNAS',
        'CASI_ESTADO',
        'CASI_OBSERVACIONES',

    ];

    public static function rules($id = 0)
    {
        $rules = [
            'TERC_ID' => ['required', 'numeric'],
            'CARG_ID' => ['nullable', 'numeric'],
            'PLNT_ID' => ['required', 'numeric'],
            'CASI_TIPO_PERSONAL' => ['nullable', 'in:AUXILIAR,ADMINISTRATIVO'],
            'CASI_TIPO_JORNADA' => ['nullable', 'in:OPERATIVO,ADMINISTRATIVO'],
            'CASI_DIA_DESCANSO' => ['nullable', 'boolean'],
            // Grupo (G1/G2): solo informativo, no afecta el calculo
            // de horas ordinarias/extras.
            'CASI_GRUPO' => ['nullable', 'in:G1,G2'],
            'CASI_FECHA' => ['required', 'date'],
            // Antes exigía 'date_format:H:i:s' (24 horas exactas). El
            // campo ahora se diligencia en formato 12 horas con AM/PM
            // (ej. "07:00 AM", ver x-forms.input format="..." en
            // form-inputs.blade.php).
            //
            // CORRECCION: se había cambiado a la regla 'date' pensando
            // que era "más flexible", pero 'date' en Laravel usa
            // date_parse() + checkdate() internamente, lo cual exige
            // que el valor tenga componente de FECHA (día/mes/año). Un
            // texto que es SOLO una hora, como "07:00 AM", no tiene
            // esos componentes, así que checkdate() siempre falla y el
            // campo se rechaza como "No es una fecha válida" aunque el
            // valor esté perfectamente bien escrito. Por eso fallaba
            // tanto al crear como al editar, con o sin conexión.
            //
            // La regla correcta para validar SOLO el formato de una
            // hora de 12h con AM/PM es 'date_format:h:i A' (coincide
            // exactamente con "07:00 AM" / "10:30 AM"), y el
            // controlador (beforeSave) sigue normalizando de vuelta a
            // H:i:s antes de guardar.
            'CASI_HORAENTRADA' => ['nullable', 'date_format:h:i A'],
            'CASI_HORASALIDA' => ['nullable', 'date_format:h:i A'],
            'CASI_HORASTRABAJADAS' => ['nullable', 'numeric'],
            'CASI_HORASEXTRAS' => ['nullable', 'numeric'],
            'CASI_ESTADO' => ['required', 'string', 'max:20'],
            'CASI_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}
