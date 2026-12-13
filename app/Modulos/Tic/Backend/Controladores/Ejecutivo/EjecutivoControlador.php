<?php

namespace App\Modulos\Tic\Backend\Controladores\Ejecutivo;

use App\Modulos\Tic\Backend\Servicios\Ejecutivo\EjecutivoServicio;
use App\Modulos\Tic\Backend\Servicios\Indicadores\CacheIndicadores;
use App\Modulos\Tic\Backend\Servicios\Indicadores\FuenteIndicadores;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Resumen ejecutivo para gerencia (§3.8): pantalla y PDF (Resumen-ejecutivo-TI-<ym>.pdf) con la
 * misma hoja Blade (tic::ejecutivo.hoja). Ven: Admin y Gerencia (tic-gerencia). El envío por correo queda para la
 * fase 3 (CorreoTiServicio); EjecutivoServicio::textoCorreo ya arma el cuerpo.
 */
class EjecutivoControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function permisos(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->verCostos(), 403, 'El resumen ejecutivo es para el administrador y gerencia.');

        return $p;
    }

    /** Los últimos 12 meses (el selector del original). */
    public static function meses(): array
    {
        $hoy = Fecha::ahora()->format('Y-m');
        $out = [];
        for ($k = 0; $k < 12; $k++) {
            $ym = Fecha::sumarMesesYm($hoy, -$k);
            $out[$ym] = Fecha::MESES[(int) substr($ym, 5, 2) - 1].' '.substr($ym, 0, 4);
        }

        return $out;
    }

    protected function ym(Request $r): string
    {
        $ym = (string) $r->query('ym', '');

        return array_key_exists($ym, self::meses()) ? $ym : Fecha::ahora()->format('Y-m');
    }

    public static function datos(string $ym): array
    {
        return CacheIndicadores::recordar('ejecutivo:'.$ym, function () use ($ym) {
            $kpi = FuenteIndicadores::kpi();

            return (new EjecutivoServicio($kpi, FuenteIndicadores::nombres(FuenteIndicadores::correosResponsables($kpi->datos()))))->datos($ym);
        });
    }

    protected static function conGraficas(): bool
    {
        // informe_pdf_graficos = NO → PDF sin gráficas (§3.8)
        return Texto::siNo(ConfiguracionTiServicio::get('informe_pdf_graficos', 'SI'));
    }

    public function index(Request $r)
    {
        $this->permisos();
        $ym = $this->ym($r);

        return view('tic::ejecutivo.index', ['R' => self::datos($ym), 'ym' => $ym, 'meses' => self::meses()]);
    }

    public function pdf(Request $r)
    {
        $this->permisos();
        $ym = $this->ym($r);

        return self::pdfDe($ym)->download('Resumen-ejecutivo-TI-'.$ym.'.pdf');
    }

    /** El PDF del mes (lo usará también el informe mensual de la fase 3). */
    public static function pdfDe(string $ym): \Barryvdh\DomPDF\PDF
    {
        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])
            ->loadView('tic::ejecutivo.pdf', ['R' => self::datos($ym), 'graficas' => self::conGraficas()])
            ->setPaper('a4', 'portrait');
    }
}
