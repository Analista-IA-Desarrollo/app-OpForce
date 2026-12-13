<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Parametro;
use Illuminate\Validation\ValidationException;

/**
 * Parámetros de Control Fluvial (FLU_PARAMETROS con respaldo en config/control_fluvial.php).
 * Uso: Parametros::valor('radio_defecto_m'), Parametros::todos() (clave => valor tipado).
 */
class ParametrosServicio
{
    protected static ?array $cache = null;

    public static function todos(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }
        $r = [];
        foreach (config('control_fluvial.parametros', []) as $clave => $def) {
            $r[$clave] = static::tipar($def[0], $def[3]);
        }
        try {
            foreach (Parametro::query()->get(['PARA_CLAVE', 'PARA_VALOR', 'PARA_TIPO']) as $p) {
                $r[$p->PARA_CLAVE] = static::tipar($p->PARA_VALOR, $p->PARA_TIPO);
            }
        } catch (\Throwable) {
            // Sin tabla (antes de migrar): se usan los valores de config
        }

        return static::$cache = $r;
    }

    public static function valor(string $clave, $defecto = null)
    {
        return static::todos()[$clave] ?? $defecto;
    }

    public static function olvidar(): void
    {
        static::$cache = null;
    }

    /** Guarda varios valores validando tipo y rango. */
    public static function guardar(array $valores): int
    {
        $n = 0;
        $errores = [];
        $filas = Parametro::query()->whereIn('PARA_CLAVE', array_keys($valores))->get()->keyBy('PARA_CLAVE');
        foreach ($valores as $clave => $valor) {
            $p = $filas[$clave] ?? null;
            if (! $p) {
                continue;
            }
            $valor = str_replace(',', '.', trim((string) $valor));
            if ($p->PARA_TIPO !== 'texto') {
                if (! is_numeric($valor)) {
                    $errores[$clave] = $p->PARA_NOMBRE.': escribe un número.';

                    continue;
                }
                if ($p->PARA_TIPO === 'entero' && (float) $valor != (int) $valor) {
                    $errores[$clave] = $p->PARA_NOMBRE.': debe ser un número entero.';

                    continue;
                }
                if (($p->PARA_MIN !== null && $valor < $p->PARA_MIN) || ($p->PARA_MAX !== null && $valor > $p->PARA_MAX)) {
                    $errores[$clave] = $p->PARA_NOMBRE.': debe estar entre '.(0 + $p->PARA_MIN).' y '.(0 + $p->PARA_MAX).'.';

                    continue;
                }
            }
            if ((string) $p->PARA_VALOR !== $valor) {
                $p->PARA_VALOR = $valor;
                $p->save();
                $n++;
            }
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
        static::olvidar();

        return $n;
    }

    protected static function tipar($v, ?string $tipo)
    {
        return match ($tipo) {
            'entero' => (int) $v,
            'decimal' => (float) $v,
            default => (string) $v,
        };
    }
}
