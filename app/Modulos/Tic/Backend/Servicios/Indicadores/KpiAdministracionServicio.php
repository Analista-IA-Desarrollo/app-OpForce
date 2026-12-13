<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\KpiNota;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Lo que se escribe desde la pantalla de indicadores: notas de análisis (api_kpiNota gs:4366), metas (api_kpiMeta),
 * «no aplica» (api_kpiAplica gs:4325) y las fotos del histórico (TIC_KPI_HISTORIAL, D23).
 * Las reglas de quién puede hacer cada cosa están en el controlador (PlataformaTiPermisos).
 */
class KpiAdministracionServicio
{
    /**
     * Notas de un indicador (D21: por compañía, con el mes visible). Las más nuevas primero, hasta 20.
     *
     * @return list<array{fecha:string, autor:string, texto:string, ym:string, empresa:string}>
     */
    public static function notas(string $id, string $emp): array
    {
        return KpiNota::query()->where('TIKN_INDICADOR', $id)
            ->when($emp === 'consolidado', fn ($q) => $q->whereNull('TIKN_EMPRESA'), fn ($q) => $q->where('TIKN_EMPRESA', $emp))
            ->orderByDesc('TIKN_FECHACREADO')->orderByDesc('TIKN_ID')->limit(20)->get()
            ->map(fn ($n) => ['fecha' => $n->TIKN_FECHACREADO?->format('Y-m-d H:i') ?? '', 'autor' => (string) $n->TIKN_AUTORNOMBRE, 'texto' => (string) $n->TIKN_TEXTO,
                'ym' => (string) $n->TIKN_PERIODO, 'empresa' => $n->TIKN_EMPRESA ?: 'consolidado'])->all();
    }

    public static function agregarNota(string $id, string $ym, string $emp, string $texto, $usuario): void
    {
        if (! KpiCatalogo::def($id)) {
            throw new InvalidArgumentException('No encontré ese indicador.');
        }
        $texto = mb_substr(trim($texto), 0, 600);
        if ($texto === '') {
            throw new InvalidArgumentException('Escribe el análisis.');
        }
        KpiNota::create([
            'TIKN_INDICADOR' => $id, 'TIKN_PERIODO' => $ym, 'TIKN_EMPRESA' => $emp === 'consolidado' ? null : $emp,
            'EMPL_ID' => $emp === 'consolidado' ? null : ConfiguracionTiServicio::emplId($emp),
            'USER_ID' => $usuario?->id, 'TIKN_AUTORNOMBRE' => mb_substr((string) ($usuario?->name ?? ''), 0, 150), 'TIKN_TEXTO' => $texto,
        ]);
    }

    /** Cambia la meta (en las mismas unidades que se ven en pantalla). El retorno tiene además el límite «se evalúa». */
    public static function cambiarMeta(string $id, mixed $valor, mixed $valor2, string $usuario): void
    {
        $d = KpiCatalogo::def($id);
        if (! $d) {
            throw new InvalidArgumentException('Ese indicador no tiene meta.');
        }
        $v = self::numero($valor);
        if ($v === null) {
            throw new InvalidArgumentException('Escribe la meta como un número.');
        }
        $v2 = null;
        if ($d['sentido'] === 'retorno' && $valor2 !== null && $valor2 !== '') {
            $v2 = self::numero($valor2);
            if ($v2 === null || $v2 < $v) {
                throw new InvalidArgumentException('El límite «se evalúa» debe ser un número mayor o igual que la meta.');
            }
        }
        ConfiguracionTiServicio::guardar('kpi_meta_'.$d['n'], self::texto($v), $usuario);
        if ($v2 !== null) {
            ConfiguracionTiServicio::guardar('kpi_meta_14_max', self::texto($v2), $usuario);
        }
        CacheIndicadores::olvidarHuella();
    }

    /** Marca (aplica = false) o desmarca un indicador como «no aplica» a una compañía (nunca al consolidado). */
    public static function marcarAplica(string $id, string $empresa, bool $aplica, string $usuario): void
    {
        if (! KpiCatalogo::def($id) || ! in_array($empresa, PlataformaTiCatalogo::EMPRESAS, true)) {
            throw new InvalidArgumentException('Indicador o compañía no válidos.');
        }
        $k = $id.':'.$empresa;
        $lista = array_values(array_filter(array_map('trim', explode(';', (string) ConfiguracionTiServicio::get('kpi_noaplica', ''))), fn ($x) => $x !== '' && $x !== $k));
        if (! $aplica) {
            $lista[] = $k;
        }
        ConfiguracionTiServicio::guardar('kpi_noaplica', implode(';', $lista), $usuario);
        CacheIndicadores::olvidarHuella();
    }

    /**
     * Guarda (upsert) la foto de los indicadores del mes en TIC_KPI_HISTORIAL. La usará la fase 3 el día 1 de cada mes
     * (D23); desde la pantalla la puede lanzar el administrador. Devuelve cuántas filas guardó.
     */
    public static function guardarFotos(KpiServicio $kpi, string $ym, string $usuario): int
    {
        $filas = $kpi->valoresParaFoto($ym);
        DB::transaction(function () use ($filas, $usuario) {
            foreach ($filas as $f) {
                $clave = ['TIKH_INDICADOR' => $f['indicador'], 'TIKH_ALCANCE' => $f['alcance'], 'TIKH_PERIODO' => $f['periodo']];
                $valores = ['TIKH_RESULTADO' => $f['resultado'], 'TIKH_NUMERADOR' => $f['numerador'], 'TIKH_DENOMINADOR' => $f['denominador'],
                    'EMPL_ID' => $f['alcance'] === 'consolidado' ? null : ConfiguracionTiServicio::emplId($f['alcance']), 'TIKH_FECHAELIMINADO' => null];
                if (DB::table('TIC_KPI_HISTORIAL')->where($clave)->exists()) {
                    DB::table('TIC_KPI_HISTORIAL')->where($clave)->update($valores + ['TIKH_MODIFICADOPOR' => $usuario, 'TIKH_FECHAMODIFICADO' => now()]);
                } else {
                    DB::table('TIC_KPI_HISTORIAL')->insert($clave + $valores + ['TIKH_CREADOPOR' => $usuario, 'TIKH_FECHACREADO' => now()]);
                }
            }
        });
        CacheIndicadores::olvidarHuella();

        return count($filas);
    }

    protected static function numero(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        if (! preg_match('/^-?\d+([.,]\d+)?$/', $s)) {
            return null;
        }

        return (float) str_replace(',', '.', $s); // metas: «4,5» o «4.5» (sin separador de miles)
    }

    protected static function texto(float $v): string
    {
        return rtrim(rtrim(number_format($v, 4, '.', ''), '0'), '.');
    }
}
