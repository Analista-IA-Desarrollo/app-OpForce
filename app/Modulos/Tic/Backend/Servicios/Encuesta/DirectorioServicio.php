<?php

namespace App\Modulos\Tic\Backend\Servicios\Encuesta;

use App\Modulos\Tic\Backend\Servicios\Importacion\ImportadorPlataformaTiServicio;
use App\Modulos\Tic\Backend\Servicios\Importacion\LectorLibro;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Directorio CORREOS CORPORATIVOS (§1.22, D12): se recarga subiendo el .xlsx. Mismas reglas que dirLeer_
 * (gs:6690-6710): columnas NOMBRES/NOMBRE y CORREO obligatorias, ESTADO (solo «active») y EMPRESA opcionales;
 * se ignoran «libre», «na», «n/a» y correos inválidos. El archivo es la lista completa: quien no viene queda inactivo.
 */
class DirectorioServicio
{
    public function cargar(string $ruta, string $usuario): array
    {
        $lib = new LectorLibro($ruta);
        $hoja = null;
        foreach ($lib->nombres() as $n) {
            if (preg_match('/correos?\s*corporativos?/i', $n)) {
                $hoja = $n;
            }
        }
        $hoja ??= $lib->nombres()[0] ?? null;
        $filas = $hoja ? $lib->filas($hoja) : [];
        if (! $filas) {
            throw new RuntimeException('El archivo está vacío.');
        }
        $enc = array_map(fn ($v) => Texto::encabezado($v), $filas[0]);
        $col = function (array $nombres) use ($enc): int {
            foreach ($enc as $i => $e) {
                if (in_array($e, $nombres, true)) {
                    return $i;
                }
            }

            return -1;
        };
        [$cN, $cC, $cE, $cEm] = [$col(['nombres', 'nombre']), $col(['correo']), $col(['estado']), $col(['empresa'])];
        if ($cN < 0 || $cC < 0) {
            throw new RuntimeException('El directorio debe tener las columnas NOMBRES y CORREO en la primera fila.');
        }
        $res = ['leidas' => 0, 'activos' => 0, 'inactivos' => 0, 'omitidas' => 0, 'retirados' => 0];
        $ahora = now();
        DB::transaction(function () use ($filas, $cN, $cC, $cE, $cEm, $usuario, $ahora, &$res) {
            $vistos = [];
            foreach (array_slice($filas, 1) as $f) {
                if ($f === []) {
                    continue;
                }
                $res['leidas']++;
                $nombre = trim((string) ($f[$cN] ?? ''));
                $correo = Texto::correo($f[$cC] ?? '');
                if (! $correo || $nombre === '' || in_array(mb_strtolower($nombre), ['libre', 'na', 'n/a'], true) || isset($vistos[$correo])) {
                    $res['omitidas']++;

                    continue;
                }
                $vistos[$correo] = true;
                $activo = $cE < 0 || mb_strtolower(trim((string) ($f[$cE] ?? ''))) === 'active';
                $empTxt = $cEm >= 0 ? trim((string) ($f[$cEm] ?? '')) : '';
                $empresa = $empTxt === '' ? null : ConfiguracionTiServicio::empresaCanonica($empTxt);
                $datos = ['TIDI_NOMBRE' => mb_substr($nombre, 0, 150), 'TIDI_CLAVE' => mb_substr(ImportadorPlataformaTiServicio::claveNombre($nombre), 0, 150),
                    'TIDI_EMPRESA' => $empresa ? mb_substr($empresa, 0, 80) : null, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa), 'TIDI_ACTIVO' => $activo, 'TIDI_FECHAELIMINADO' => null];
                $existe = DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', mb_substr($correo, 0, 150))->exists();
                if ($existe) {
                    DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', mb_substr($correo, 0, 150))->update($datos + ['TIDI_MODIFICADOPOR' => $usuario, 'TIDI_FECHAMODIFICADO' => $ahora]);
                } else {
                    DB::table('TIC_DIRECTORIO')->insert($datos + ['TIDI_CORREO' => mb_substr($correo, 0, 150), 'TIDI_CREADOPOR' => $usuario, 'TIDI_FECHACREADO' => $ahora]);
                }
                $res[$activo ? 'activos' : 'inactivos']++;
            }
            if ($vistos) {
                $res['retirados'] = DB::table('TIC_DIRECTORIO')->where('TIDI_ACTIVO', true)->whereNotIn('TIDI_CORREO', array_keys($vistos))
                    ->update(['TIDI_ACTIVO' => false, 'TIDI_MODIFICADOPOR' => $usuario, 'TIDI_FECHAMODIFICADO' => $ahora]);
            }
        });

        return $res;
    }
}
